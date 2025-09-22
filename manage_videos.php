<?php
// manage_videos.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php");
    exit();
}

$videos = [];
$message = "";

// --- Gérer la suppression de vidéo ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $video_id_to_delete = intval($_GET['id']);

    if ($video_id_to_delete > 0) {
        $conn->begin_transaction(); // Démarre une transaction pour l'atomicité

        try {
            // 1. Récupérer les noms de fichiers pour suppression physique
            $sql_get_files = "SELECT filename, thumbnail FROM videos WHERE id = ?";
            if ($stmt_get_files = $conn->prepare($sql_get_files)) {
                $stmt_get_files->bind_param("i", $video_id_to_delete);
                $stmt_get_files->execute();
                $result_files = $stmt_get_files->get_result();
                $file_paths = $result_files->fetch_assoc();
                $stmt_get_files->close();
            } else {
                throw new Exception("Erreur de préparation pour récupérer les noms de fichiers: " . $conn->error);
            }

            // 2. Supprimer les entrées associées dans `video_genres`
            $sql_delete_genres = "DELETE FROM video_genres WHERE video_id = ?";
            if ($stmt_delete_genres = $conn->prepare($sql_delete_genres)) {
                $stmt_delete_genres->bind_param("i", $video_id_to_delete);
                $stmt_delete_genres->execute();
                $stmt_delete_genres->close();
            } else {
                throw new Exception("Erreur de préparation pour supprimer les genres associés: " . $conn->error);
            }

            // 3. Supprimer les entrées associées dans `comments` (si vous avez une table de commentaires)
            // if (table_exists('comments', $conn)) { // Vous pouvez ajouter une fonction pour vérifier l'existence de la table
            $sql_delete_comments = "DELETE FROM comments WHERE video_id = ?";
            if ($stmt_delete_comments = $conn->prepare($sql_delete_comments)) {
                $stmt_delete_comments->bind_param("i", $video_id_to_delete);
                $stmt_delete_comments->execute();
                $stmt_delete_comments->close();
            } else {
                // Ce n'est pas une erreur fatale si la table commentaires n'existe pas ou la requête échoue
                // error_log("Erreur de préparation pour supprimer les commentaires: " . $conn->error);
            }
            // }

            // 4. Supprimer les entrées associées dans `favorites` (si vous avez une table de favoris)
            // if (table_exists('favorites', $conn)) {
            $sql_delete_favorites = "DELETE FROM favorites WHERE video_id = ?";
            if ($stmt_delete_favorites = $conn->prepare($sql_delete_favorites)) {
                $stmt_delete_favorites->bind_param("i", $video_id_to_delete);
                $stmt_delete_favorites->execute();
                $stmt_delete_favorites->close();
            } else {
                // error_log("Erreur de préparation pour supprimer les favoris: " . $conn->error);
            }
            // }

            // 5. Supprimer les entrées associées dans `video_views` ou `history` (si vous avez ces tables)
            // if (table_exists('video_views', $conn)) {
            $sql_delete_views = "DELETE FROM video_views WHERE video_id = ?";
            if ($stmt_delete_views = $conn->prepare($sql_delete_views)) {
                $stmt_delete_views->bind_param("i", $video_id_to_delete);
                $stmt_delete_views->execute();
                $stmt_delete_views->close();
            } else {
                // error_log("Erreur de préparation pour supprimer les vues: " . $conn->error);
            }
            // }

            // 6. Supprimer la vidéo de la table `videos` (DOIT ÊTRE LA DERNIÈRE ÉTAPE SQL)
            $sql_delete_video = "DELETE FROM videos WHERE id = ?";
            if ($stmt_delete_video = $conn->prepare($sql_delete_video)) {
                $stmt_delete_video->bind_param("i", $video_id_to_delete);
                $stmt_delete_video->execute();
                $stmt_delete_video->close();
            } else {
                throw new Exception("Erreur de préparation pour supprimer la vidéo: " . $conn->error);
            }

            $conn->commit(); // Valider la transaction

            // 7. Suppression physique des fichiers après succès de la BDD
            if ($file_paths) {
                $video_path = "uploads/videos/" . $file_paths['filename'];
                $thumbnail_path = "uploads/thumbnails/" . $file_paths['thumbnail'];

                if (file_exists($video_path)) {
                    unlink($video_path);
                }
                if (file_exists($thumbnail_path)) {
                    unlink($thumbnail_path);
                }
            }

            $message = "La vidéo et toutes ses données associées ont été supprimées avec succès.";

        } catch (Exception $e) {
            $conn->rollback(); // Annuler la transaction en cas d'erreur
            $message = "Erreur lors de la suppression de la vidéo : " . $e->getMessage();
        }
    } else {
        $message = "ID de vidéo invalide pour la suppression.";
    }
}


// --- Récupérer toutes les vidéos pour l'affichage ---
if ($conn) {
    $sql_get_videos = "SELECT id, title, description, thumbnail, uploaded_at FROM videos ORDER BY uploaded_at DESC";
    if ($stmt_get_videos = $conn->prepare($sql_get_videos)) {
        if ($stmt_get_videos->execute()) {
            $result_videos = $stmt_get_videos->get_result();
            while ($row = $result_videos->fetch_assoc()) {
                $videos[] = $row;
            }
        } else {
            $message = "Erreur lors de la récupération des vidéos : " . $stmt_get_videos->error;
        }
        $stmt_get_videos->close();
    } else {
        $message = "Erreur de préparation de la requête des vidéos : " . $conn->error;
    }
}

// Fermer la connexion à la base de données
if ($conn && $conn->ping()) { // Vérifie si la connexion est toujours active avant de la fermer
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Gérer les Vidéos - Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles génériques (header/footer) à reprendre ou à mettre dans style.css */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #141414;
            color: #e5e5e5;
        }

        header {
            background-color: #000;
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
        }

        .logo {
            color: #e50914;
            font-size: 2em;
            font-weight: bold;
            text-decoration: none;
        }

        nav a {
            color: #e5e5e5;
            text-decoration: none;
            margin: 0 15px;
            font-size: 1.1em;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #b3b3b3;
        }

        .admin-dashboard-container { /* Renommé pour correspondre à votre style */
            max-width: 1000px;
            margin: 40px auto;
            background-color: #222;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            padding: 30px;
        }

        h1 {
            color: #e50914;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
        }

        .message {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 5px;
            font-weight: bold;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #badbcc;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .video-list-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: #333;
            border-radius: 8px;
            overflow: hidden; /* Pour que les coins arrondis fonctionnent avec la bordure */
        }

        .video-list-table th, .video-list-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #444;
            color: #e5e5e5;
        }

        .video-list-table th {
            background-color: #e50914;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        .video-list-table tr:last-child td {
            border-bottom: none;
        }

        .video-list-table tr:nth-child(even) {
            background-color: #3a3a3a; /* Couleur légèrement différente pour les lignes paires */
        }
        
        .video-list-table img {
            width: 80px;
            height: auto;
            border-radius: 4px;
            vertical-align: middle;
        }

        .video-list-table .actions {
            display: flex;
            gap: 10px;
            justify-content: flex-start; /* Aligner les boutons à gauche */
        }

        .action-button {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
            font-size: 0.9em;
            text-align: center;
        }

        .action-button.edit {
            background-color: #007bff; /* Bleu */
            color: white;
        }

        .action-button.edit:hover {
            background-color: #0056b3;
        }

        .action-button.delete {
            background-color: #dc3545; /* Rouge */
            color: white;
        }

        .action-button.delete:hover {
            background-color: #c82333;
        }

        .no-videos-found {
            text-align: center;
            padding: 30px;
            color: #aaa;
            font-style: italic;
            font-size: 1.1em;
        }
        
        /* Styles pour le menu utilisateur (dropdown) */
        .auth a, .user-menu a {
            color: #e5e5e5;
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 15px;
            border-radius: 5px;
            border: 1px solid #e5e5e5;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .auth a:hover, .user-menu a:hover {
            background-color: #e5e5e5;
            color: #000;
        }

        .user-menu {
            position: relative;
            display: inline-block;
        }

        .user-menu .dropdown-content {
            display: none;
            position: absolute;
            background-color: #2a2a2a;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.8);
            z-index: 1;
            right: 0;
            border-radius: 5px;
            overflow: hidden;
        }

        .user-menu .dropdown-content a {
            color: #e5e5e5;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border: none;
            margin: 0;
            text-align: left;
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        .admin-nav-links {
            text-align: center;
            margin-top: 20px;
        }

        .admin-nav-links a {
            display: inline-block;
            background-color: #e50914;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            margin: 0 10px;
            transition: background-color 0.3s ease;
        }

        .admin-nav-links a:hover {
            background-color: #ff0b16;
        }

        button {
            text-align: center;
            margin-top: 20px;
            display: inline-block;
            background-color: #e50914;
            color: white;
            padding: 6px 15px;
            border-radius: 5px;
            text-decoration: none;
        }

        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
        }

        header {
    
    position: fixed;
    top: 0;          
    left: 0;         
    width: 95%;    
    z-index: 100;
    background-color: #000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.5);
    border-bottom: 1px solid #222;
}

body {
    padding-top: 80px;
}


body, html {
    margin: 0;
    padding: 0; 
}


main {
    padding-top: 80px;
}

main {
        opacity: 0; /* Commence invisible */
        animation: fadeIn 1s ease-out forwards; /* Anime en 0.6 secondes */
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
            
        }
    }
    </style>
    <script>
        function confirmDelete(title) {
            return confirm("Êtes-vous sûr de vouloir supprimer la vidéo : '" + title + "' ?\nCette action est irréversible et supprimera également tous les commentaires, favoris, et associations de genres liés à cette vidéo.");
        }
    </script>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main class="admin-dashboard-container">
        <h1>Gérer les Vidéos</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo (strpos($message, 'succès') !== false) ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($videos)): ?>
            <table class="video-list-table">
                <thead>
                    <tr>
                        <th>Miniature</th>
                        <th>Titre</th>
                        <th>Description</th>
                        <th>Date d'Upload</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($videos as $video): ?>
                        <tr>
                            <td>
                                <img src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>">
                            </td>
                            <td><?php echo htmlspecialchars($video['title']); ?></td>
                            <td><?php echo substr(htmlspecialchars($video['description']), 0, 100); ?>...</td>
                            <td><?php echo date("d/m/Y", strtotime($video['uploaded_at'])); ?></td>
                            <td class="actions">
                                <a href="edit_video.php?id=<?php echo htmlspecialchars($video['id']); ?>" class="action-button edit"><i class="fas fa-edit"></i></a>
                                <a href="manage_videos.php?action=delete&id=<?php echo htmlspecialchars($video['id']); ?>" class="action-button delete" onclick="return confirmDelete('<?php echo htmlspecialchars(addslashes($video['title'])); ?>');"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-videos-found">Aucune vidéo trouvée pour le moment. <a href="upload.php" style="color:#e50914;">Uploadez-en une !</a></p>
        <?php endif; ?>
        <div class="admin-nav-links">
            <a href="admin_dashboard.php">Retour au Tableau de Bord Admin</a>
        </div>

    </main>

<?php include 'footer.php' ; ?>
</body>
</html>