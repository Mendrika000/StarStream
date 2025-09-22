<?php
session_start();
require_once 'config.php'; // Inclure le fichier de connexion à la base de données

// Initialiser un tableau pour stocker les vidéos
$videos = [];
$search_query = ""; // Pour stocker le terme de recherche

// Vérifier si une recherche a été soumise
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
    // Construction de la requête SQL pour la recherche
    $sql = "SELECT id, title, description, thumbnail, filename, views FROM videos WHERE title LIKE ? OR description LIKE ? ORDER BY uploaded_at DESC";
    if ($stmt = $conn->prepare($sql)) {
        $param_search = "%" . $search_query . "%";
        $stmt->bind_param("ss", $param_search, $param_search);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $videos[] = $row;
            }
        } else {
            echo "Erreur lors de l'exécution de la recherche : " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Erreur de préparation de la requête de recherche : " . $conn->error;
    }
} else {
    // Récupérer toutes les vidéos si aucune recherche n'est active
    if ($conn) {
        // Sélectionnez toutes les vidéos avec les informations nécessaires
        $sql = "SELECT id, title, description, thumbnail, filename, views FROM videos ORDER BY uploaded_at DESC";
        if ($stmt = $conn->prepare($sql)) {
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $videos[] = $row;
                }
            } else {
                echo "Erreur lors de la récupération des vidéos : " . $stmt->error;
            }
            $stmt->close();
        } else {
            echo "Erreur de préparation de la requête : " . $conn->error;
        }
    } else {
        echo "Erreur : Impossible de se connecter à la base de données.";
    }
}

function format_views($views) {
    if ($views >= 1000000) return round($views / 1000000, 1) . 'M';
    if ($views >= 1000) return round($views / 1000, 1) . 'K';
    return number_format($views, 0, ',', ' ');
}

// Fermer la connexion après utilisation (si elle n'est pas déjà fermée par la recherche)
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
    <title>Catalogue</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Inclure ou lier les mêmes styles que pour index.php */
        /* C'est idéalement ici que vous mettriez un lien vers un fichier style.css partagé */
        /* Pour l'instant, je duplique les styles pour la démonstration */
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

        .search-bar input {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #e5e5e5;
        }
        .search-bar button {
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            background-color: #e50914;
            color: white;
            cursor: pointer;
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

        /* ---- Styles pour les cartes vidéo améliorées ---- */
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            padding: 20px 0;
            max-width: 1300px;
            margin: 30px auto;
        }

        .video-card {
            background-color: #1a1a1a;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.6);
            transition: all 0.3s ease;
            text-decoration: none;
            color: #e5e5e5;
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid transparent;
            opacity: 0;
            transform: translateY(20px);
            animation: slideUp 0.8s ease-out forwards;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .video-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 35px rgba(0,0,0,0.8);
            background-color: #2a2a2a;
            border-color: #444;
        }

        .video-card:focus {
            outline: 2px solid #e50914;
            outline-offset: 2px;
        }

        /* Image container avec overlay */
        .video-image-container {
            position: relative;
            overflow: hidden;
            aspect-ratio: 16/9;
        }

        .video-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            display: block;
            transition: transform 0.5s ease;
        }

        .video-card:hover img {
            transform: scale(1.05);
        }

        .video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                to bottom,
                transparent 0%,
                transparent 60%,
                rgba(0, 0, 0, 0.8) 100%
            );
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .video-card:hover .video-overlay {
            opacity: 1;
        }

        .play-button {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.8);
            background: rgba(229, 9, 20, 0.9);
            border: none;
            border-radius: 50%;
            width: 60px; /* Taille plus grande */
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55); /* Animation de rebond */
            opacity: 0;
        }

        .video-card:hover .play-button {
            transform: translate(-50%, -50%) scale(1);
            opacity: 1;
        }

        .play-button:hover {
            background: #e50914;
            transform: translate(-50%, -50%) scale(1.1);
        }

        .video-card-info {
            padding: 18px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .video-card-info h3 {
            font-size: 1.4em;
            margin-top: 0;
            margin-bottom: 10px;
            color: #e50914;
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.4;
        }

        .video-card-info p {
            font-size: 0.95em;
            color: #b3b3b3;
            line-height: 1.5;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            margin-bottom: 16px;
            flex: 1;
        }

        .video-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 8px;
            border-top: 1px solid #333;
        }

        .video-views {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #b3b3b3;
            font-size: 1em;
            font-weight: 600;
        }

        /* Styles pour le titre de section "Catalogue de vidéos" */
        .catalogue-header h2 {
            text-align: center;
            color: #e5e5e5;
            font-size: 2.8em;
            margin-top: 60px;
            margin-bottom: 40px;
            text-shadow: 2px 2px 5px rgba(0,0,0,0.5);
            position: relative;
            padding-bottom: 10px;
        }

        .catalogue-header h2::after {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            bottom: 0;
            width: 80px;
            height: 4px;
            background-color: #e50914;
            border-radius: 2px;
        }

        .no-videos-message {
            text-align: center;
            padding: 50px;
            font-size: 1.2em;
            color: #aaa;
        }
        
        /* Styles pour le nombre de vues */
        .video-views {
            display: block;
            margin-top: 10px;
            color: #b3b3b3;
            font-size: 1em;
            font-weight: 600;
        }
        .video-views i {
            margin-right: 5px;
            color: #e50914;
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
        <section class="catalogue-videos">
            <div class="catalogue-header">
                <h2>
                    <?php echo !empty($search_query) ? 'Résultats pour "' . htmlspecialchars($search_query) . '"' : 'Catalogue de vidéos'; ?>
                </h2>
            </div>
            <div class="video-grid">
                <?php if (!empty($videos)): ?>
                    <?php foreach ($videos as $video): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" class="video-card">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>">
                            <div class="video-overlay"></div>
                            <button class="play-button" aria-label="Lire la vidéo" tabindex="-1">
                                <i class="fas fa-play" aria-hidden="true"></i>
                            </button>
                            <div class="video-card-info">
                                <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                <p><?php echo htmlspecialchars($video['description']); ?></p>
                                <span class="video-views"><i class="fas fa-eye"></i> <?php echo format_views($video['views']); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-videos-message">
                        <?php echo !empty($search_query) ? 'Aucune vidéo trouvée pour votre recherche.' : 'Aucune vidéo n\'est disponible dans le catalogue pour le moment.'; ?>
                    </p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer>
    <?php include 'footer.php' ; ?>
    </footer>
</body>
</html>