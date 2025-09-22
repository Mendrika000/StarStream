<?php
// index.php
session_start();
require_once 'config.php'; // Inclure le fichier de connexion à la base de données

// Initialiser un tableau pour stocker les vidéos
$videos = [];
$popular_videos = [];
$featured_video = null;

// Récupère l'ID de la vidéo la plus populaire
$most_popular_video_id = null;
$sql_popular = "SELECT id FROM videos ORDER BY views DESC LIMIT 1";
if ($result_popular = $conn->query($sql_popular)) {
    if ($row_popular = $result_popular->fetch_assoc()) {
        $most_popular_video_id = $row_popular['id'];
    }
    $result_popular->close();
}

if ($conn) {
    // Récupérer la vidéo vedette (par exemple, la plus vue)
    $sql_featured = "SELECT id, title, description, thumbnail, views FROM videos ORDER BY views DESC LIMIT 1";
    if ($stmt_featured = $conn->prepare($sql_featured)) {
        if ($stmt_featured->execute()) {
            $result_featured = $stmt_featured->get_result();
            $featured_video = $result_featured->fetch_assoc();
        }
        $stmt_featured->close();
    }

    // Récupérer les 8 dernières vidéos ajoutées
    $sql_latest = "SELECT id, title, description, thumbnail, filename, views FROM videos ORDER BY uploaded_at DESC LIMIT 8";
    if ($stmt_latest = $conn->prepare($sql_latest)) {
        if ($stmt_latest->execute()) {
            $result_latest = $stmt_latest->get_result();
            while ($row = $result_latest->fetch_assoc()) {
                $videos[] = $row;
            }
        } else {
            error_log("Erreur lors de la récupération des vidéos (index.php) : " . $stmt_latest->error);
        }
        $stmt_latest->close();
    }

    // Récupérer les 8 vidéos les plus populaires
    $sql_popular = "SELECT id, title, description, thumbnail, views FROM videos ORDER BY views DESC LIMIT 8";
    if ($stmt_popular = $conn->prepare($sql_popular)) {
        if ($stmt_popular->execute()) {
            $result_popular = $stmt_popular->get_result();
            while ($row = $result_popular->fetch_assoc()) {
                $popular_videos[] = $row;
            }
        }
        $stmt_popular->close();
    }
} else {
    error_log("Erreur : Impossible de se connecter à la base de données (index.php).");
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Accueil</title>
    <link rel="stylesheet" href="style.css">
    
    <div style="display: none;">
        <img src="photo/1.PNG" alt="" loading="eager">
        <img src="photo/2.PNG" alt="" loading="eager">
        <img src="photo/3.PNG" alt="" loading="eager">
        <img src="photo/4.PNG" alt="" loading="eager">
        <img src="photo/5.PNG" alt="" loading="eager">
        <img src="photo/6.PNG" alt="" loading="eager">
        <img src="photo/7.PNG" alt="" loading="eager">
        <img src="photo/8.PNG" alt="" loading="eager">
        <img src="photo/9.PNG" alt="" loading="eager">
        <img src="photo/10.PNG" alt="" loading="eager">
        <img src="photo/11.PNG" alt="" loading="eager">
    </div>

    <style>
        /* Importation des nouvelles polices */
        @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Poppins:wght@400;600&display=swap');

        /* Styles de base */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            background: linear-gradient(180deg, #1f1f1f 0%, #141414 100%);
            color: #e5e5e5;
            line-height: 1.6;
        }
        body, html {
            margin: 0;
            padding: 0;
        }

        /* Header */
        header {
            background-color: #000;
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
            position: fixed;
            top: 0;
            left: 0;
            width: 95%;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.5);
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

        /* Search Bar */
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
            transition: background-color 0.3s ease;
        }
        .search-bar button:hover {
            background-color: #ff0b16;
        }

        /* Auth Section & User Dropdown */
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
            top: calc(100% + 5px);
        }

        .user-menu .dropdown-content a {
            color: #e5e5e5;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border: none;
            margin: 0;
            text-align: left;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        /* Section Hero avec le background et le contenu */
        .hero-section {
            height: 100vh;
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            overflow: hidden;
            padding: 50px;
            background-size: cover;
            background-position: center;
            animation: background-slideshow 40s infinite ease-in-out;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(229, 9, 20, 0.1) 0%, rgba(0, 0, 0, 0.3) 50%, rgba(229, 9, 20, 0.1) 100%);
            z-index: 1;
            animation: overlay-pulse 8s ease-in-out infinite;
        }
        
        @keyframes overlay-pulse {
            0%, 100% { opacity: 0.3; }
            50% { opacity: 0.6; }
        }
        
        @keyframes background-slideshow {
            0%, 100% { background-image: url('photo/1.PNG'); }
            10% { background-image: url('photo/2.PNG'); }
            20% { background-image: url('photo/3.PNG'); }
            30% { background-image: url('photo/4.PNG'); }
            40% { background-image: url('photo/5.PNG'); }
            50% { background-image: url('photo/6.PNG'); }
            60% { background-image: url('photo/7.PNG'); }
            70% { background-image: url('photo/8.PNG'); }
            80% { background-image: url('photo/9.PNG'); }
            90% { background-image: url('photo/10.PNG'); }
        }
        
        /* Conteneur pour le contenu dynamique */
        .hero-content-container {
            position: relative;
            width: 100%;
            max-width: 800px;
            z-index: 101;
            margin-top: 200px; /* Ajout pour recadrer plus bas */
        }
        
        /* Styles pour la vidéo vedette */
        .featured-video {
            position: relative;
            width: 100%;
            height: 400px; /* Modifié pour recadrer plus petit */
            background-size: cover;
            background-position: center;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.7);
            cursor: pointer;
            transition: transform 0.3s ease;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            text-decoration: none;
            color: inherit;
        }

        .featured-video:hover {
            transform: scale(1.02);
        }
        
        .featured-video-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(180deg, rgba(0,0,0,0) 50%, rgba(0,0,0,0.9) 100%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            text-align: center;
            padding: 20px;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .featured-video:hover .featured-video-overlay {
            opacity: 1;
        }
        
        .featured-video-info h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 3em;
            margin-top: 0;
            margin-bottom: 10px;
            color: #fff;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.8);
            line-height: 1.2;
            font-weight: 700;
        }
        
        .featured-video-info p {
            font-family: 'Poppins', sans-serif;
            font-size: 1.2em;
            margin: 0 auto 15px auto;
            line-height: 1.6;
            color: #e5e5e5;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.6);
            max-width: 80%;
        }

        .cta-button {
            display: inline-block;
            background-color: #e50914;
            color: white;
            padding: 15px 30px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 1.2em;
            font-weight: bold;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.4);
            margin-top: 10px;
        }

        .cta-button:hover {
            background-color: #ff0b16;
            transform: translateY(-2px);
        }

        /* Badge "Le plus populaire" */
        .popular-badge {
            color: yellow;
            padding: 5px 10px;
            font-size: 5.9em;
            font-weight: bold;
            margin-bottom: 10px;
            text-shadow: 0 4px 8px black(0,0,0,0.4);
            
        }

        /* Ajout de style pour le nombre de vues */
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

        /* Sections de vidéos */
        .latest-videos h2, .popular-videos h2 {
            text-align: center;
            color: #e5e5e5;
            font-size: 2.8em;
            margin-top: 60px;
            margin-bottom: 40px;
            text-shadow: 2px 2px 5px rgba(0,0,0,0.5);
            position: relative;
            padding-bottom: 10px;
            opacity: 0;
            animation: fadeInDown 0.8s ease-out forwards;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .latest-videos h2::after, .popular-videos h2::after {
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

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            padding: 50px;
            max-width: 1300px;
            margin: 30px auto;
        }

        .video-card {
            background-color: #1a1a1a;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.6);
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            text-decoration: none;
            color: #e5e5e5;
            position: relative;
            display: flex;
            flex-direction: column;
            opacity: 0;
            animation: slideInUp 0.6s ease-out forwards;
        }

        .video-card:nth-child(1) { animation-delay: 0.1s; }
        .video-card:nth-child(2) { animation-delay: 0.2s; }
        .video-card:nth-child(3) { animation-delay: 0.3s; }
        .video-card:nth-child(4) { animation-delay: 0.4s; }
        .video-card:nth-child(5) { animation-delay: 0.5s; }
        .video-card:nth-child(6) { animation-delay: 0.6s; }
        .video-card:nth-child(7) { animation-delay: 0.7s; }
        .video-card:nth-child(8) { animation-delay: 0.8s; }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .video-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 20px 40px rgba(229, 9, 20, 0.3);
            background-color: #2a2a2a;
        }

        .video-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(229, 9, 20, 0.1) 0%, transparent 50%);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
        }

        .video-card:hover::before {
            opacity: 1;
        }

        img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            display: block;
            border-bottom: 2px solid #e50914;
            transition: transform 0.3s ease, filter 0.3s ease;
            position: relative;
            z-index: 2;
        }

        .video-card:hover img {
            transform: scale(1.05);
            filter: brightness(1.1) contrast(1.1);
        }

        .video-card-info {
            padding: 18px;
            flex-grow: 1;
            position: relative;
            z-index: 2;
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
            margin-bottom: 0;
        }

        .no-videos-message {
            text-align: center;
            padding: 50px;
            font-size: 1.2em;
            color: #aaa;
            grid-column: 1 / -1;
        }
        
        .load-more-button-container {
            text-align: center;
            margin: 20px 0;
        }
        
        .load-more-button {
            background: linear-gradient(135deg, #333 0%, #555 100%);
            color: #fff;
            border: 2px solid #e50914;
            padding: 12px 30px;
            cursor: pointer;
            border-radius: 25px;
            transition: all 0.3s ease;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }

        .load-more-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(229, 9, 20, 0.4), transparent);
            transition: left 0.5s ease;
        }

        .load-more-button:hover::before {
            left: 100%;
        }

        .load-more-button:hover {
            background: linear-gradient(135deg, #e50914 0%, #ff0b16 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(229, 9, 20, 0.4);
        }

        /* Footer */
        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
        }

        main {
            opacity: 0;
            animation: fadeIn 1s ease-out forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
        .most-popular {
    position: relative;
    z-index: 10;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.most-popular:hover {
    transform: scale(1.05);
    box-shadow: 0 0 20px rgba(255, 255, 0, 0.8),
                0 0 30px rgba(255, 255, 0, 0.6),
                0 0 40px rgba(255, 255, 0, 0.4);
    border: 2px solid #ffcc00;
}

.most-popular::before {
    content: '⭐ Le plus populaire';
    position: absolute;
    text-align:center;
    top: -10px;
    left: -10px;
    padding-top: 80px;
    padding-left: 20px;
    background-color: #ffcc00;
    color: #000;
    font-weight: bold;
    padding: 4px 8px;
    border-radius: 5px;
    z-index: 11;
    font-size: 3.9em;
    animation: pulse 1.5s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}
    </style>
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main>
        <section class="hero-section">
            <div class="hero-content-container">
                <?php if (!empty($featured_video)): ?>
                    <a href="watch.php?id=<?php echo htmlspecialchars($featured_video['id']); ?>" class="featured-video" style="background-image: url('uploads/thumbnails/<?php echo htmlspecialchars($featured_video['thumbnail']); ?>');">
                        <div class="featured-video-overlay">
                            <div class="featured-video-info">
                                <div class="popular-badge"><i class="fas fa-crown"></i></div>
                                <h1><?php echo htmlspecialchars($featured_video['title']); ?></h1>
                                <p><?php echo htmlspecialchars($featured_video['description']); ?></p>
                                <span class="video-views"><i class="fas fa-eye"></i> <?php echo htmlspecialchars(number_format($featured_video['views'], 0, ',', ' ')); ?></span>
                            </div>
                        </div>
                    </a>
                <?php else: ?>
                    <div class="hero-text-content">
                        <h1>Plongez dans l'univers du Streaming !</h1>
                        <p>Découvrez une collection incroyable de vos films, séries, musiques et animés préférés. Nouveautés chaque semaine !</p>
                        <a href="catalogue.php" class="cta-button">Explorer le Catalogue</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="popular-videos">
            <h2>Vidéos populaires</h2>
            <div class="video-grid">
                <?php if (!empty($popular_videos)): ?>
                    <?php foreach ($popular_videos as $video): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" class="video-card <?php echo ($video['id'] == $most_popular_video_id) ? 'most-popular' : ''; ?>">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>">
                            <div class="video-card-info">
                                <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                <p><?php echo htmlspecialchars($video['description']); ?></p>
                                <span class="video-views"><i class="fas fa-eye"></i> <?php echo htmlspecialchars(number_format($video['views'], 0, ',', ' ')); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-videos-message">Aucune vidéo populaire pour le moment.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="latest-videos">
            <h2>Dernières vidéos ajoutées</h2>
            <div class="video-grid" id="latest-video-grid">
                <?php if (!empty($videos)): ?>
                    <?php foreach ($videos as $video): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" class="video-card">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>">
                            <div class="video-card-info">
                                <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                <p><?php echo htmlspecialchars($video['description']); ?></p>
                                <span class="video-views"><i class="fas fa-eye"></i> <?php echo htmlspecialchars(number_format($video['views'], 0, ',', ' ')); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-videos-message">Aucune vidéo n'a encore été ajoutée. Uploadez-en une via le <a href="upload.php" style="color: #e50914;">tableau de bord admin</a> !</p>
                <?php endif; ?>
            </div>
            
            <div class="load-more-button-container">
                <button id="loadMoreButton" class="load-more-button">Charger plus</button>
            </div>
        </section>
    </main>

    <footer>
    <p>&copy; 2025 StarStream. Tous droits réservés.</p>
    </footer>

    <script>
    let offset = 8; // Commence après les 8 premières vidéos
    const loadMoreButton = document.getElementById('loadMoreButton');
    const videoGrid = document.getElementById('latest-video-grid');

    // Animation au scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
            }
        });
    }, observerOptions);

    // Observer tous les éléments animés
    document.addEventListener('DOMContentLoaded', () => {
        const animatedElements = document.querySelectorAll('.video-card, .latest-videos h2, .popular-videos h2');
        animatedElements.forEach(el => {
            observer.observe(el);
        });
    });

    if (loadMoreButton) {
    loadMoreButton.addEventListener('click', function() {
        // Ajouter un effet de chargement
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Chargement...';
        this.disabled = true;
        
        fetch('load_more_videos.php?offset=' + offset)
            .then(response => response.json())
            .then(videos => {
                if (videos.length > 0) {
                    videos.forEach((video, index) => {
                        const videoCard = document.createElement('a');
                        videoCard.href = `watch.php?id=${video.id}`;
                        videoCard.className = 'video-card';
                        videoCard.style.animationDelay = `${index * 0.1}s`;
                        videoCard.innerHTML = `
                            <img src="uploads/thumbnails/${video.thumbnail}" alt="Miniature de ${video.title}">
                            <div class="video-card-info">
                                <h3>${video.title}</h3>
                                <p>${video.description}</p>
                                <span class="video-views"><i class="fas fa-eye"></i> ${Intl.NumberFormat("fr-FR").format(video.views || 0)} vues</span>
                            </div>
                        `;
                        videoGrid.appendChild(videoCard);
                        observer.observe(videoCard);
                    });
                    offset += videos.length;
                    
                    // Restaurer le bouton
                    this.innerHTML = 'Charger plus';
                    this.disabled = false;
                } else {
                    this.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Erreur lors du chargement des vidéos:', error);
                this.innerHTML = 'Erreur - Réessayer';
                this.disabled = false;
            });
    });
}
    </script>
</body>
</html>