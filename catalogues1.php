<?php
// nouveautes.php
session_start();
require_once 'config.php';

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = $loggedIn ? $_SESSION["username"] : "Invité";
$userRole = $loggedIn ? $_SESSION["role"] : "guest";

// Initialisation de la pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$videos_per_page = 12; // Nombre de vidéos par page
$offset = ($page - 1) * $videos_per_page;

// Compter le nombre total de vidéos pour la pagination
$count_sql = "SELECT COUNT(*) FROM videos";
$total_videos = 0;
if ($stmt_count = $conn->prepare($count_sql)) {
    $stmt_count->execute();
    $stmt_count->bind_result($total_videos);
    $stmt_count->fetch();
    $stmt_count->close();
}
$total_pages = ceil($total_videos / $videos_per_page);

// Récupérer les dernières vidéos
$sql = "SELECT id, title, description, thumbnail, views FROM videos ORDER BY uploaded_at DESC LIMIT ? OFFSET ?";
$videos = [];
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ii", $videos_per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $videos[] = $row;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Catalogue</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles spécifiques ou écrasés si besoin */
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
        }
        h1 {
            font-size: 3.5em;
            margin-bottom: 30px;
            color: white;
            text-align: center;
        }
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px; /* Augmente l'espace entre les cartes */
            padding: 50px;
            max-width: 1300px; /* Peut être augmenté pour plus de vidéos par ligne */
            margin: 30px auto;
        }
        .video-card {
            background-color: #1a1a1a; /* Fond plus sombre pour les cartes */
            border-radius: 12px; /* Coins plus arrondis */
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.6); /* Ombre plus prononcée */
            transition: transform 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
            text-decoration: none;
            color: #e5e5e5;
            position: relative; /* Pour les effets de superposition */
            display: flex; /* Utilise flexbox pour le contenu */
            flex-direction: column;
        }

        .video-card:hover {
            transform: translateY(-8px); /* Soulève davantage la carte au survol */
            box-shadow: 0 12px 35px rgba(0,0,0,0.8); /* Ombre encore plus intense */
            background-color: #2a2a2a; /* Légèrement plus clair au survol */
        }

        .video-card img {
            width: 100%;
            height: 180px; /* Augmente la hauteur de la miniature */
            object-fit: cover;
            display: block;
            border-bottom: 2px solid #e50914; /* Ajoute une petite ligne rouge sous l'image */
        }

        .video-card-info {
            padding: 18px; /* Augmente le rembourrage */
            flex-grow: 1; /* Permet à la section info de prendre l'espace restant */
        }

        .video-card-info h3 {
            font-size: 1.4em; /* Titre légèrement plus grand */
            margin-top: 0;
            margin-bottom: 10px;
            color: #e50914; /* Couleur rouge vif */
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .video-card-info p {
            font-size: 0.95em; /* Description légèrement plus grande */
            color: #b3b3b3;
            line-height: 1.5;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3; /* Limite la description à 3 lignes */
            -webkit-box-orient: vertical;
            margin-bottom: 0;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 40px;
            gap: 10px;
        }
        .pagination a, .pagination span {
            display: inline-block;
            padding: 8px 15px;
            border: 1px solid #444;
            border-radius: 5px;
            text-decoration: none;
            color: #e5e5e5;
            background-color: #333;
            transition: background-color 0.3s ease, border-color 0.3s ease;
        }
        .video-views {
            display: block;
            margin-top: 10px;
            color: #b3b3b3;
            font-size: 1em;
            font-weight: 600;
        }
        .pagination a:hover {
            background-color: #e50914;
            border-color: #e50914;
        }
        .pagination span.current-page {
            background-color: #e50914;
            border-color: #e50914;
            font-weight: bold;
            color: white;
        }
        .pagination span.disabled {
            opacity: 0.5;
            cursor: not-allowed;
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

    <main>
        <h1>Catalogue de vidéo</h1>

        <div class="video-grid">
            <?php if (count($videos) > 0): ?>
                <?php foreach ($videos as $video): ?>
                    <a href="watch.php?id=<?php echo htmlspecialchars($video["id"]); ?>" class="video-card">
                        <img src="uploads/thumbnails/<?php echo htmlspecialchars($video["thumbnail"]); ?>" alt="<?php echo htmlspecialchars($video["title"]); ?>">
                        <div class="video-card-info">
                                <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                <p><?php echo htmlspecialchars($video['description']); ?></p>
                                <span class="video-views"><i class="fas fa-eye"></i> <?php echo htmlspecialchars(number_format($video['views'], 0, ',', ' ')); ?></span>
                        </div>    
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; font-size: 1.2em; color: #bbb;">Aucun vidéo pour le moment. Revenez bientôt !</p>
            <?php endif; ?>
        </div>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>">&laquo; Précédent</a>
            <?php else: ?>
                <span class="disabled">&laquo; Précédent</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="<?php echo ($i == $page) ? 'current-page' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>">Suivant &raquo;</a>
            <?php else: ?>
                <span class="disabled">Suivant &raquo;</span>
            <?php endif; ?>
        </div>
    </main>

    <footer>
    <p>&copy; 2025 StarStream. Tous droits réservés.</p>
    </footer>
</body>
</html>