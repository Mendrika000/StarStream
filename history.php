<?php
// history.php
session_start();
require_once 'config.php'; // Inclure le fichier de configuration de la base de données

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = $loggedIn ? htmlspecialchars($_SESSION["username"]) : "Invité";
$userRole = $loggedIn ? htmlspecialchars($_SESSION["role"]) : "guest";
$user_id = $loggedIn ? $_SESSION["id"] : null;

// Vérifier si l'utilisateur est connecté, sinon rediriger immédiatement
if (!$loggedIn || !$user_id) {
    header("location: login.php");
    exit();
}

// --- LOGIQUE DE TRAITEMENT DES ACTIONS (déplacée en haut) ---

// Gérer le nettoyage complet de l'historique
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["clear_history"])) {
    if ($conn) {
        $sql_clear = "DELETE FROM user_history WHERE user_id = ?";
        if ($stmt_clear = $conn->prepare($sql_clear)) {
            $stmt_clear->bind_param("i", $user_id);
            if ($stmt_clear->execute()) {
                // Redirection après succès pour éviter le re-traitement
                header("Location: history.php");
                exit();
            } else {
                // Si une erreur se produit, afficher un message et ne pas rediriger
                echo "Erreur lors du nettoyage de l'historique: " . $stmt_clear->error;
            }
            $stmt_clear->close();
        } else {
            echo "Erreur de préparation de la requête de nettoyage: " . $conn->error;
        }
    } else {
        echo "Erreur de connexion à la base de données pour le nettoyage.";
    }
}

// Gérer la suppression d'une vidéo spécifique de l'historique
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["remove_history_video"]) && isset($_POST["video_id"])) {
    $video_id_to_remove = $_POST['video_id'];

    if ($conn) {
        $sql_delete = "DELETE FROM user_history WHERE user_id = ? AND video_id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("ii", $user_id, $video_id_to_remove);
            if ($stmt_delete->execute()) {
                // Redirection après succès
                header("Location: history.php");
                exit();
            } else {
                echo "Erreur lors de la suppression de la vidéo de l'historique: " . $stmt_delete->error;
            }
            $stmt_delete->close();
        } else {
            echo "Erreur de préparation de la requête de suppression: " . $conn->error;
        }
    } else {
        echo "Erreur de connexion à la base de données pour la suppression.";
    }
}


// Récupérer les vidéos de l'historique de l'utilisateur
$history_videos = []; // Tableau pour stocker les vidéos de l'historique

// Reconnexion à la base de données si la connexion a été fermée lors du traitement des POST
if (!isset($conn) || !$conn) {
    require 'config.php';
}

if ($conn) {
    $sql = "SELECT v.id, v.title, v.description, v.filename, v.thumbnail, v.views, uh.viewed_at
            FROM user_history uh
            JOIN videos v ON uh.video_id = v.id
            WHERE uh.user_id = ?
            ORDER BY uh.viewed_at DESC";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $history_videos[] = $row;
            }
        } else {
            echo "Erreur lors de la récupération de l'historique: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Erreur de préparation de la requête: " . $conn->error;
    }

} else {
    echo "Erreur de connexion à la base de données.";
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Mon Historique</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles généraux (header/footer/body) peuvent être repris du style.css ou d'autres pages */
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

        .search-bar {
            display: flex;
        }
        .search-bar input {
            padding: 8px 15px;
            border-radius: 5px 0 0 5px;
            border: 1px solid #333;
            background-color: #333;
            color: #e5e5e5;
            flex-grow: 1;
        }

        .search-bar button {
            background-color: #e50914;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 0 5px 5px 0;
            cursor: pointer;
            margin-left: -1px;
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
        
        main {
            padding: 20px 40px;
            min-height: 70vh; /* Assure que le contenu pousse le footer vers le bas */
        }

        .page-title {
            color: #e50914;
            text-align: center;
            font-size: 2.8em;
            margin-bottom: 40px;
            margin-top: 20px;
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 25px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .video-item {
            background-color: #222;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.4);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
        }

        .video-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.6);
        }

        .video-item img {
            width: 100%;
            height: 150px; /* Hauteur fixe pour les miniatures */
            object-fit: cover;
            display: block;
        }

        .video-item-info {
            padding: 15px;
        }

        .video-item-info h3 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 1.2em;
            height: 2.4em; /* Limite la hauteur du titre à deux lignes */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #e5e5e5;
        }

        .video-item-info h3 a {
            color: #e5e5e5;
            text-decoration: none;
        }

        .video-item-info h3 a:hover {
            color: #e50914;
        }

        .video-item-meta {
            font-size: 0.9em;
            color: #aaa;
            margin-bottom: 10px;
        }

        .no-history-message {
            text-align: center;
            font-size: 1.5em;
            color: #ccc;
            margin-top: 50px;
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
            /* Styles pour les boutons de gestion de l'historique */
            .history-actions {
            text-align: right;
            margin-bottom: 20px;
        }

        .clear-history-button {
            background-color: #e50914;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.3s ease;
        }

        .clear-history-button:hover {
            background-color: #c40811;
        }

        .remove-history-button {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(229, 9, 20, 0.9); /* Rouge Netflix semi-transparent */
            color: white;
            border: none;
            border-radius: 50%; /* Rond */
            width: 30px;
            height: 30px;
            font-size: 1.2em;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            opacity: 0; /* Caché par défaut */
            transition: opacity 0.3s ease;
        }

        .video-item:hover .remove-history-button {
            opacity: 1; /* Apparaît au survol */
        }

        .remove-history-button:hover {
            background-color: rgba(196, 8, 17, 1); /* Rouge plus foncé au survol */
            transform: scale(1.1);
        }
    </style>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main>
        <h1 class="page-title">Mon Historique de Visionnage</h1>

        <?php if (empty($history_videos)): ?>
            <p class="no-history-message">Votre historique de visionnage est vide. Commencez à regarder des vidéos pour le remplir !</p>
        <?php else: ?>
            <div class="history-actions">
                <form action="history.php" method="post" style="display:inline;">
                    <button type="submit" name="clear_history" class="clear-history-button">Nettoyer l'historique</button>
                </form>
            </div>
            <div class="video-grid">
                <?php foreach ($history_videos as $video): ?>
                    <div class="video-item">
                        <a href="watch.php?id=<?php echo htmlspecialchars($video["id"]); ?>">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($video["thumbnail"]); ?>" alt="<?php echo htmlspecialchars($video["title"]); ?> thumbnail">
                        </a>
                        <div class="video-item-info">
                            <h3><a href="watch.php?id=<?php echo htmlspecialchars($video["id"]); ?>"><?php echo htmlspecialchars($video["title"]); ?></a></h3>
                            <p class="video-item-meta">
                                Dernière vue: <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($video["viewed_at"]))); ?><br>
                                Vues: <?php echo htmlspecialchars($video["views"]); ?>
                            </p>
                        </div>
                        <form action="history.php" method="post" style="display:inline;">
                            <input type="hidden" name="video_id" value="<?php echo htmlspecialchars($video["id"]); ?>">
                            <button type="submit" name="remove_history_video" class="remove-history-button" title="Supprimer de l'historique">
                                &times;
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

<?php include 'footer.php' ; ?>
</body>
</html>
<?php
// Fermer la connexion à la fin du script
if (isset($conn) && $conn) {
    $conn->close();
}
?>