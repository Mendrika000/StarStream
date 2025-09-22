<?php
// genres.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

$selected_genre_id = isset($_GET['genre_id']) ? intval($_GET['genre_id']) : 0;
$selected_genre_name = "Tous les Genres"; // Default text
$all_genres = []; // Pour stocker tous les genres disponibles
$videos = []; // Pour stocker les vidéos à afficher

// --- 1. Récupérer tous les genres disponibles pour affichage dans la barre latérale ou en haut ---
if ($conn) {
    $sql_get_genres = "SELECT id, name FROM genres ORDER BY name ASC";
    if ($stmt_get_genres = $conn->prepare($sql_get_genres)) {
        if ($stmt_get_genres->execute()) {
            $result_genres = $stmt_get_genres->get_result();
            while ($row = $result_genres->fetch_assoc()) {
                $all_genres[] = $row;
                // Si un genre est sélectionné, trouver son nom
                if ($selected_genre_id == $row['id']) {
                    $selected_genre_name = htmlspecialchars($row['name']);
                }
            }
        } else {
            // Gérer l'erreur de récupération des genres
            error_log("Erreur lors de la récupération des genres: " . $stmt_get_genres->error);
        }
        $stmt_get_genres->close();
    } else {
        error_log("Erreur de préparation de la requête des genres: " . $conn->error);
    }
}


// --- 2. Récupérer les vidéos basées sur le genre sélectionné ou toutes les vidéos si aucun genre n'est sélectionné ---
$sql_videos = "SELECT v.id, v.title, v.description, v.thumbnail, v.views FROM videos v ";
$params = [];
$types = "";

if ($selected_genre_id > 0) {
    $sql_videos .= "JOIN video_genres vg ON v.id = vg.video_id WHERE vg.genre_id = ? ";
    $params[] = $selected_genre_id;
    $types .= "i";
}

$sql_videos .= "ORDER BY v.uploaded_at DESC"; // Ou un autre ordre, par exemple les plus vues

if ($conn) {
    if ($stmt_videos = $conn->prepare($sql_videos)) {
        if (!empty($params)) {
            $stmt_videos->bind_param($types, ...$params);
        }
        if ($stmt_videos->execute()) {
            $result_videos = $stmt_videos->get_result();
            while ($row = $result_videos->fetch_assoc()) {
                $videos[] = $row;
            }
        } else {
            error_log("Erreur lors de la récupération des vidéos: " . $stmt_videos->error);
        }
        $stmt_videos->close();
    } else {
        error_log("Erreur de préparation de la requête des vidéos: " . $conn->error);
    }
}

// Fermer la connexion
if ($conn && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title><?php echo $selected_genre_name; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles génériques (header/footer) - à idéalement mettre dans style.css */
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

        /* Styles spécifiques à la page genres */
        .genres-page-container {
            max-width: 1200px;
            margin: 40px auto;
            display: flex;
            gap: 60px;
            padding: 0 20px;
        }

        .genres-sidebar {
            flex: 0 0 250px; /* Largeur fixe pour la barre latérale */
            background-color: #222;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            padding: 20px;
        }

        .genres-sidebar h2 {
            color: #e50914;
            font-size: 1.8em;
            margin-top: 50px;
            margin-bottom: 20px;
            text-align: center;
            border-bottom: 2px solid #e50914;
            padding-bottom: 10px;
        }

        .genres-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .genres-list li {
            margin-bottom: 10px;
        }

        .genres-list a {
            display: block;
            padding: 10px 15px;
            background-color: #333;
            color: #e5e5e5;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease, color 0.3s ease;
            font-size: 1.1em;
        }

        .genres-list a:hover {
            background-color: #e50914;
            color: white;
        }

        .genres-list a.active {
            background-color: #e50914;
            color: white;
            font-weight: bold;
        }

        .videos-grid-container {
            flex: 1; /* Prend l'espace restant */
            background-color: #222;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            padding: 20px;
        }

        .videos-grid-container h1 {
            color: #e50914;
            text-align: center;
            margin-bottom: 30px;
            margin-top:50px;
            font-size: 2.5em;
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
        }

        .video-item {
            background-color: #333;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            transition: transform 0.2s ease;
            text-decoration: none; /* Pour que le lien englobe tout */
            display: flex;
            flex-direction: column;
        }

        .video-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.5);
        }

        .video-item img {
            width: 100%;
            height: 150px; /* Hauteur fixe pour les miniatures */
            object-fit: cover;
            display: block;
        }

        .video-info {
            padding: 15px;
            color: #e5e5e5;
            flex-grow: 1; /* Permet à l'info de prendre l'espace restant */
        }

        .video-info h3 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 1.2em;
            color: #e50914;
            white-space: nowrap; /* Empêche le retour à la ligne */
            overflow: hidden; /* Cache le texte qui dépasse */
            text-overflow: ellipsis; /* Ajoute des points de suspension */
        }

        .video-info p {
            font-size: 0.9em;
            color: #aaa;
            line-height: 1.4;
            max-height: 3.8em; /* Limite la description à environ 3 lignes */
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .video-views {
            font-size: 0.8em;
            color: #777;
            text-align: right;
            margin-top: 10px;
        }

        .no-videos-message {
            text-align: center;
            color: #aaa;
            font-style: italic;
            margin-top: 30px;
            font-size: 1.2em;
        }

        /* Styles pour le menu utilisateur (dropdown) - IMPORTANT DE LE GARDER OU DE LE METTRE DANS style.css */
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
        .search-bar input {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #e5e5e5;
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

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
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
    padding-top: 100px;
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

    <main class="genres-page-container">
        <aside class="genres-sidebar">
            <h2>Explorer par Genre</h2>
            <ul class="genres-list">
                <li>
                    <a href="genres.php" class="<?php echo ($selected_genre_id == 0) ? 'active' : ''; ?>">
                        Tous les Genres
                    </a>
                </li>
                <?php if (!empty($all_genres)): ?>
                    <?php foreach ($all_genres as $genre): ?>
                        <li>
                            <a href="genres.php?genre_id=<?php echo htmlspecialchars($genre['id']); ?>" 
                               class="<?php echo ($selected_genre_id == $genre['id']) ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($genre['name']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li><p style="color:#aaa; text-align: center; font-style: italic;">Aucun genre trouvé.</p></li>
                <?php endif; ?>
            </ul>
        </aside>

        <section class="videos-grid-container">
            <h1>Vidéos : <?php echo $selected_genre_name; ?></h1>

            <?php if (!empty($videos)): ?>
                <div class="video-grid">
                    <?php foreach ($videos as $video): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" class="video-item">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>">
                            <div class="video-info">
                                <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                <p><?php echo htmlspecialchars($video['description']); ?></p>
                                <div class="video-views"><i class="fas fa-eye"></i> <?php echo htmlspecialchars($video['views']); ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="no-videos-message">Aucune vidéo trouvée pour <?php echo $selected_genre_name == "Tous les Genres" ? "le moment" : "ce genre"; ?>.</p>
            <?php endif; ?>
        </section>
    </main>

    <footer>
    <p>&copy; 2025 StarStream. Tous droits réservés.</p>
    </footer>
</body>
</html>