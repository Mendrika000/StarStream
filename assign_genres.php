<?php
// assign_genres.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

$video_id = isset($_GET['video_id']) ? intval($_GET['video_id']) : 0;
$video_title = "";
$all_genres = []; // Tous les genres disponibles
$assigned_genres_ids = []; // Les IDs des genres déjà assignés à cette vidéo
$message = ""; // Pour les messages de succès ou d'erreur

// Vérifier si un ID de vidéo valide est fourni
if ($video_id <= 0) {
    header("location: manage_video_genres.php"); // Rediriger si pas d'ID valide
    exit();
}

// --- Récupérer les informations de la vidéo ---
$sql_video = "SELECT title FROM videos WHERE id = ?";
if ($stmt_video = $conn->prepare($sql_video)) {
    $stmt_video->bind_param("i", $video_id);
    $stmt_video->execute();
    $stmt_video->bind_result($video_title);
    if (!$stmt_video->fetch()) {
        // Vidéo non trouvée, rediriger
        header("location: manage_video_genres.php");
        exit();
    }
    $stmt_video->close();
} else {
    $message = "Erreur de préparation de la requête vidéo.";
}

// --- Récupérer tous les genres disponibles ---
$sql_all_genres = "SELECT id, name FROM genres ORDER BY name ASC";
if ($stmt_all_genres = $conn->prepare($sql_all_genres)) {
    $stmt_all_genres->execute();
    $result_all_genres = $stmt_all_genres->get_result();
    while ($row = $result_all_genres->fetch_assoc()) {
        $all_genres[] = $row;
    }
    $stmt_all_genres->close();
} else {
    $message = "Erreur de préparation de la requête des genres.";
}

// --- Récupérer les genres déjà assignés à cette vidéo ---
$sql_assigned_genres = "SELECT genre_id FROM video_genres WHERE video_id = ?";
if ($stmt_assigned_genres = $conn->prepare($sql_assigned_genres)) {
    $stmt_assigned_genres->bind_param("i", $video_id);
    $stmt_assigned_genres->execute();
    $result_assigned_genres = $stmt_assigned_genres->get_result();
    while ($row = $result_assigned_genres->fetch_assoc()) {
        $assigned_genres_ids[] = $row['genre_id'];
    }
    $stmt_assigned_genres->close();
} else {
    $message = "Erreur de préparation de la requête des genres assignés.";
}

// --- Gérer la soumission du formulaire (mise à jour des genres de la vidéo) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_genres'])) {
    $selected_genre_ids = isset($_POST['genres']) ? $_POST['genres'] : []; // Tableau des IDs des genres cochés

    $conn->begin_transaction(); // Commencer une transaction pour l'atomicité

    try {
        // 1. Supprimer toutes les associations existantes pour cette vidéo
        $sql_delete_old_assignments = "DELETE FROM video_genres WHERE video_id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete_old_assignments)) {
            $stmt_delete->bind_param("i", $video_id);
            $stmt_delete->execute();
            $stmt_delete->close();
        } else {
            throw new Exception("Erreur de préparation de la suppression des anciennes associations.");
        }

        // 2. Insérer les nouvelles associations
        if (!empty($selected_genre_ids)) {
            $sql_insert_new_assignments = "INSERT INTO video_genres (video_id, genre_id) VALUES (?, ?)";
            if ($stmt_insert = $conn->prepare($sql_insert_new_assignments)) {
                foreach ($selected_genre_ids as $genre_id) {
                    $stmt_insert->bind_param("ii", $video_id, $genre_id);
                    $stmt_insert->execute();
                }
                $stmt_insert->close();
            } else {
                throw new Exception("Erreur de préparation de l'insertion des nouvelles associations.");
            }
        }

        $conn->commit(); // Valider la transaction
        $message = "Genres mis à jour avec succès pour " . htmlspecialchars($video_title) . ".";
        // Après succès, on met à jour $assigned_genres_ids pour refléter les changements sur la page sans recharger
        $assigned_genres_ids = $selected_genre_ids;

    } catch (Exception $e) {
        $conn->rollback(); // Annuler la transaction en cas d'erreur
        $message = "Erreur lors de la mise à jour des genres : " . $e->getMessage();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Assigner les Genres à "<?php echo htmlspecialchars($video_title); ?>" - Administration AnimZe</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles génériques (header/footer) à reprendre ou à mettre dans style.css */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #141414;
            color: #e5e5e5;
        }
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

        .admin-dashboard-container { /* Réutiliser le style du dashboard admin */
            max-width: 900px;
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

        .form-section {
            padding: 20px;
            background-color: #2a2a2a;
            border-radius: 8px;
            border: 1px solid #333;
        }

        .form-section h2 {
            color: #e50914;
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 1.8em;
            text-align: center;
        }

        .genres-checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .genre-checkbox-item {
            display: flex;
            align-items: center;
            background-color: #333;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #444;
        }

        .genre-checkbox-item input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            accent-color: #e50914; /* Couleur de la case cochée */
        }

        a{
            text-decoration: none;
            color: white;
        }

        .genre-checkbox-item label {
            color: #e5e5e5;
            font-weight: normal;
            cursor: pointer;
        }

        .form-actions {
            text-align: center;
        }

        .form-actions button {
            background-color: #e50914;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-size: 1.1em;
            cursor: pointer;
            transition: background-color 0.3s ease;
            margin: 0 10px;
        }

        .form-actions button:hover {
            background-color: #c40812;
        }

        .form-actions .back-button {
            background-color: #555;
        }

        .form-actions .back-button:hover {
            background-color: #777;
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
        
        .no-genres-available {
            text-align: center;
            color: #ccc;
            font-style: italic;
            margin-top: 20px;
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
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main class="admin-dashboard-container">
        <h1>Assigner les Genres à : "<?php echo htmlspecialchars($video_title); ?>"</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo (strpos($message, 'Erreur') === false) ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <h2>Sélectionnez les genres</h2>
            <?php if (!empty($all_genres)): ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?video_id=' . $video_id; ?>" method="post">
                    <div class="genres-checkbox-grid">
                        <?php foreach ($all_genres as $genre): ?>
                            <div class="genre-checkbox-item">
                                <input type="checkbox" id="genre_<?php echo htmlspecialchars($genre['id']); ?>" name="genres[]" value="<?php echo htmlspecialchars($genre['id']); ?>"
                                    <?php echo in_array($genre['id'], $assigned_genres_ids) ? 'checked' : ''; ?>>
                                <label for="genre_<?php echo htmlspecialchars($genre['id']); ?>"><?php echo htmlspecialchars($genre['name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="update_genres">Mettre à jour les Genres</button>
                        <button><a href="manage_video_genres.php">Retour à la liste des vidéos</a></button>
                    </div>
                </form>
            <?php else: ?>
                <p class="no-genres-available">Aucun genre n'est disponible. Veuillez <a href="manage_genres.php" style="color: #e50914;">ajouter des genres</a> d'abord.</p>
                <div class="form-actions" style="margin-top: 20px;">
                    <button><a href="manage_video_genres.php">Retour à la liste des vidéos</a></button>
                </div>
            <?php endif; ?>
        </div>

    </main>

<?php include 'footer.php' ; ?>
</body>
</html>