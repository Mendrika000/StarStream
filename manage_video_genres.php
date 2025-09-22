<?php
// manage_video_genres.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

$videos = [];

// Récupérer toutes les vidéos existantes
if ($conn) {
    $sql = "SELECT id, title, filename, uploaded_at FROM videos ORDER BY uploaded_at DESC";
    if ($stmt = $conn->prepare($sql)) {
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $videos[] = $row;
            }
        } else {
            echo "Erreur lors de la récupération des vidéos: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Erreur de préparation de la requête: " . $conn->error;
    }
} else {
    echo "Erreur de connexion à la base de données.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Gérer les Genres des Vidéos - Admin</title>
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

        .video-list-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .video-list-table th, .video-list-table td {
            border: 1px solid #333;
            padding: 12px;
            text-align: left;
        }

        .video-list-table th {
            background-color: #3a3a3a;
            color: #e50914;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        .video-list-table tr:nth-child(even) {
            background-color: #2a2a2a;
        }

        .video-list-table tr:hover {
            background-color: #333;
        }

        .video-list-table td {
            color: #ccc;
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

        .action-button {
            background-color: #007bff; /* Bleu pour l'action */
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9em;
            transition: background-color 0.3s ease;
            display: inline-block; /* Pour les liens */
        }

        .action-button:hover {
            background-color: #0056b3;
        }

        .no-videos-message {
            text-align: center;
            color: #aaa;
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
        <h1>Gérer les Genres des Vidéos</h1>

        <?php if (!empty($videos)): ?>
            <table class="video-list-table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Nom de fichier</th>
                        <th>Date d'Upload</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($videos as $video): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($video['title']); ?></td>
                            <td><?php echo htmlspecialchars($video['filename']); ?></td>
                            <td><?php echo htmlspecialchars(date("d/m/Y", strtotime($video['uploaded_at']))); ?></td>
                            <td>
                                <a href="assign_genres.php?video_id=<?php echo htmlspecialchars($video['id']); ?>" class="action-button">Gérer les genres</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-videos-message">Aucune vidéo n'a été trouvée dans la base de données. Veuillez d'abord uploader des vidéos.</p>
        <?php endif; ?>
        <div class="admin-nav-links">
            <a href="admin_dashboard.php">Retour au Tableau de Bord Admin</a>
        </div>
    </main>

<?php include 'footer.php' ; ?>
</body>
</html>