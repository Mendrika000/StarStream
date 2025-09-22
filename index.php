<?php
// index_improved.php
session_start();
require_once 'config.php'; 
require_once 'lang.php';

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = $loggedIn ? $_SESSION["username"] : "Invité";
$userRole = $loggedIn ? $_SESSION["role"] : "guest";

$videos = [];
$popular_videos = [];
$featured_video = null;
$most_popular_video_id = null;

// Récupérer la vidéo la plus populaire pour le badge
$sql_most_popular = "SELECT id FROM videos ORDER BY views DESC LIMIT 1";
if ($result_most_popular = $conn->query($sql_most_popular)) {
    if ($row_most_popular = $result_most_popular->fetch_assoc()) {
        $most_popular_video_id = $row_most_popular['id'];
    }
    $result_most_popular->close();
}

if ($conn) {
    // Récupérer la vidéo vedette (la plus vue)
    $sql_featured = "SELECT id, title, description, thumbnail, views FROM videos ORDER BY views DESC LIMIT 1";
    if ($stmt_featured = $conn->prepare($sql_featured)) {
        if ($stmt_featured->execute()) {
            $result_featured = $stmt_featured->get_result();
            $featured_video = $result_featured->fetch_assoc();
        }
        $stmt_featured->close();
    }

    // Récupérer les 8 dernières vidéos
    $sql_latest = "SELECT id, title, description, thumbnail, filename, views, uploaded_at FROM videos ORDER BY uploaded_at DESC LIMIT 8";
    if ($stmt_latest = $conn->prepare($sql_latest)) {
        if ($stmt_latest->execute()) {
            $result_latest = $stmt_latest->get_result();
            while ($row = $result_latest->fetch_assoc()) {
                $row['time_ago'] = time_elapsed_string($row['uploaded_at']);
                $videos[] = $row;
            }
        }
        $stmt_latest->close();
    }

    // Récupérer les 8 vidéos les plus populaires
    $sql_popular = "SELECT id, title, description, thumbnail, views, uploaded_at FROM videos ORDER BY views DESC LIMIT 8";
    if ($stmt_popular = $conn->prepare($sql_popular)) {
        if ($stmt_popular->execute()) {
            $result_popular = $stmt_popular->get_result();
            while ($row = $result_popular->fetch_assoc()) {
                $row['time_ago'] = time_elapsed_string($row['uploaded_at']);
                $popular_videos[] = $row;
            }
        }
        $stmt_popular->close();
    }
}

$conn->close();

function time_elapsed_string($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return 'Il y a ' . $diff->y . ' an' . ($diff->y > 1 ? 's' : '');
    if ($diff->m > 0) return 'Il y a ' . $diff->m . ' mois';
    if ($diff->d > 0) return 'Il y a ' . $diff->d . ' jour' . ($diff->d > 1 ? 's' : '');
    if ($diff->h > 0) return 'Il y a ' . $diff->h . ' heure' . ($diff->h > 1 ? 's' : '');
    if ($diff->i > 0) return 'Il y a ' . $diff->i . ' minute' . ($diff->i > 1 ? 's' : '');
    return 'À l\'instant';
}

function format_views($views) {
    if ($views >= 1000000) return round($views / 1000000, 1) . 'M';
    if ($views >= 1000) return round($views / 1000, 1) . 'K';
    return number_format($views, 0, ',', ' ');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="StarStream - Votre plateforme de streaming préférée. Découvrez des films, séries et contenus exclusifs.">
    <meta name="keywords" content="streaming, vidéos, films, séries, divertissement">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Accueil - StarStream</title>
    
    <!-- Preload des images critiques -->
    <link rel="preload" href="photo/1.PNG" as="image">
    <link rel="preload" href="photo/2.PNG" as="image">
    
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    <div style="display: none;">
        <img src="photo/1.PNG" alt="" loading="eager">
        <img src="photo/2.PNG" alt="" loading="eager">
        <img src="photo/3.PNG" alt="" loading="eager">
        <img src="photo/4.PNG" alt="" loading="eager">
        <img src="photo/5.PNG" alt="" loading="eager">
        <img src="photo/6.PNG" alt="" loading="eager">
        <img src="photo/7.PNG" alt="" loading="eager">
        <img src="photo/8.PNG" alt="" loading="eager">
    </div>
    
    <style>
        /* Styles de base conservant le thème d'origine */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(180deg, #1f1f1f 0%, #141414 100%);
            color: #e5e5e5;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Skip link pour l'accessibilité */
        .skip-link {
            position: absolute;
            top: -40px;
            left: 6px;
            background: #e50914;
            color: white;
            padding: 8px;
            text-decoration: none;
            border-radius: 5px;
            z-index: 1000;
        }

        .skip-link:focus {
            top: 6px;
        }

        /* Header */
        header {
            background-color: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(10px);
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
            position: fixed;
            top: 0;
            left: 0;
            width: calc(100% - 80px);
            z-index: 100;
            transition: all 0.3s ease;
        }

        header.scrolled {
            background-color: rgba(0, 0, 0, 0.98);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.4);
        }

        .logo {
            color: #e50914;
            font-size: 2em;
            font-weight: bold;
            text-decoration: none;
            transition: transform 0.15s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        nav a {
            color: #e5e5e5;
            text-decoration: none;
            margin: 0 15px;
            font-size: 1.1em;
            padding: 8px 16px;
            border-radius: 5px;
            transition: all 0.3s ease;
            position: relative;
        }

        nav a:hover {
            color: #b3b3b3;
            background-color: rgba(255, 255, 255, 0.1);
        }

        nav a.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 2px;
            background-color: #e50914;
            border-radius: 1px;
        }

        /* Barre de recherche */

        .search-bar input {
            padding: 8px 15px;
            border: none;
            background-color: transparent;
            color: #e5e5e5;
            flex-grow: 1;
            outline: none;
        }

        .search-bar button {
            background-color: #e50914;
            color: white;
            padding: 8px 15px;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .search-bar button:hover {
            background-color: #f40612;
        }

        /* Menu utilisateur */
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
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        /* Main content */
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

        /* Hero section optimisée */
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
            background-image: url('photo/1.PNG');
            animation: background-slideshow 50s infinite ease-in-out;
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
        }
        
        @keyframes background-slideshow {
            0%, 100% { background-image: url('photo/1.PNG'); }
            12.5% { background-image: url('photo/2.PNG'); }
            25% { background-image: url('photo/3.PNG'); }
            37.5% { background-image: url('photo/4.PNG'); }
            50% { background-image: url('photo/5.PNG'); }
            62.5% { background-image: url('photo/6.PNG'); }
            75% { background-image: url('photo/7.PNG'); }
            87.5% { background-image: url('photo/8.PNG'); }
        }
        
        .hero-content-container {
            position: relative;
            width: 100%;
            max-width: 800px;
            z-index: 2;
            margin-top: 100px;
        }
        
        .featured-video {
            position: relative;
            width: 100%;
            height: 350px;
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

        .featured-video:focus {
            outline: 3px solid #e50914;
            outline-offset: 4px;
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
            padding: 30px;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .featured-video:hover .featured-video-overlay,
        .featured-video:focus .featured-video-overlay {
            opacity: 1;
        }
        
        .featured-video-info h1 {
            font-size: 2.5em;
            margin: 0 0 10px 0;
            color: #fff;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.8);
            line-height: 1.2;
            font-weight: bold;
        }
        
        .featured-video-info p {
            font-size: 1.1em;
            margin: 0 auto 15px auto;
            line-height: 1.6;
            color: #e5e5e5;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.6);
            max-width: 80%;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .popular-badge {
            color: #ffcc00;
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.4);
            margin-top: 10px;
        }

        .cta-button:hover {
            background-color: #f40612;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(229, 9, 20, 0.4);
        }

        .cta-button:focus {
            outline: 2px solid white;
            outline-offset: 2px;
        }

        /* Hero alternatif sans vidéo vedette */
        .hero-text-content {
            text-align: center;
            z-index: 2;
            position: relative;
        }

        .hero-text-content h1 {
            font-size: 3.5em;
            margin-bottom: 20px;
            color: white;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.8);
            font-weight: bold;
        }

        .hero-text-content p {
            font-size: 1.3em;
            margin-bottom: 30px;
            color: #e5e5e5;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.6);
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Sections de vidéos */
        .video-section {
            margin: 60px 0;
            padding: 0 40px;
        }

        .section-title {
            text-align: center;
            color: #e5e5e5;
            font-size: 2.8em;
            margin-bottom: 40px;
            text-shadow: 2px 2px 5px rgba(0,0,0,0.5);
            position: relative;
            padding-bottom: 15px;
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

        .section-title::after {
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

        /* Grille de vidéos */
        .video-content {
            padding: 30px;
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
            background-color: #333;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.6);
            transition: all 0.3s ease;
            text-decoration: none;
            color: #e5e5e5;
            position: relative;
            display: flex;
            flex-direction: column;
            opacity: 0;
            transform: translateY(20px);
            animation: slideUp 0.6s ease-out forwards;
        }

        @keyframes slideUp {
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
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 15px 35px rgba(0,0,0,0.8);
            background-color: #2a2a2a;
        }

        .video-card:focus {
            outline: 2px solid #e50914;
            outline-offset: 2px;
        }

        .video-image-container {
            position: relative;
            overflow: hidden;
        }

        .video-card img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .video-card:hover img {
            transform: scale(1.05);
        }

        .video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, transparent 60%, rgba(0, 0, 0, 0.8) 100%);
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


        .video-card-info {
            padding: 18px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .video-card-info h3 {
            font-size: 1.3em;
            margin: 0 0 8px 0;
            color: #e50914;
            font-weight: bold;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .video-card-info p {
            font-size: 0.9em;
            color: #b3b3b3;
            line-height: 1.4;
            margin: 0 0 12px 0;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex: 1;
        }

        .video-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 8px;
            border-top: 1px solid #444;
        }

        .video-views {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #b3b3b3;
            font-size: 0.9em;
            font-weight: 600;
        }

        .video-date {
            color: #888;
            font-size: 0.8em;
        }

        /* Badge "Le plus populaire" */
        .most-popular {
            position: relative;
            z-index: 10;
            border: 2px solid transparent;
        }

        .most-popular:hover {
            transform: translateY(-12px) scale(1.05);
            box-shadow: 0 0 20px rgba(255, 204, 0, 0.6),
                        0 20px 40px rgba(229, 9, 20, 0.3);
            border: 2px solid #ffcc00;
        }

        :root {
            --popu-content: '⭐ <?php echo addslashes($strings['popu']); ?>';
        }

        .most-popular::after {
            content: var(--popu-content);
            position: absolute;
            top: 5px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #ffcc00, #ffd700);
            color: #000;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 15px;
            z-index: 11;
            font-size: 0.8em;
            white-space: nowrap;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            animation: pulse 2s infinite;
            animation: pulse 2s infinite, sparkle 1s linear infinite; /* Ajout de l'animation de scintillement */
        }

        @keyframes sparkle {
            0%, 100% {
                box-shadow: 0 0 5px #ffcc00, 0 0 10px #ffcc00;
            }
            50% {
                box-shadow: 0 0 10px #ffcc00, 0 0 20px #ffd700;
            }
        }

        @keyframes pulse {
            0%, 100% { transform: translateX(-50%) scale(1); }
            50% { transform: translateX(-50%) scale(1.05); }
        }

        /* Bouton charger plus */
        .load-more-button-container {
            text-align: center;
            margin: 40px 0;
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
            font-size: 1em;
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
            background: linear-gradient(135deg, #e50914 0%, #f40612 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(229, 9, 20, 0.4);
        }

        .load-more-button:focus {
            outline: 2px solid white;
            outline-offset: 2px;
        }

        .load-more-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* États vides */
        .no-videos-message {
            text-align: center;
            padding: 50px;
            font-size: 1.2em;
            color: #aaa;
            grid-column: 1 / -1;
        }

        .no-videos-message a {
            color: #e50914;
            text-decoration: none;
        }

        .no-videos-message a:hover {
            text-decoration: underline;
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

        /* Responsive design */
        @media (max-width: 768px) {
            header {
                padding: 0 20px;
                width: calc(100% - 40px);
                flex-wrap: wrap;
            }

            .hero-section {
                height: 60vh;
                padding: 30px 20px;
            }

            .featured-video {
                height: 250px;
            }

            .featured-video-info h1 {
                font-size: 2em;
            }

            .hero-text-content h1 {
                font-size: 2.5em;
            }

            .video-section {
                padding: 0 20px;
            }

            .section-title {
                font-size: 2.2em;
            }

            .video-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
        }

        @media (max-width: 480px) {
            .hero-section {
                height: 50vh;
            }

            .video-grid {
                grid-template-columns: 1fr;
            }

            .featured-video-info h1 {
                font-size: 1.8em;
            }

            .hero-text-content h1 {
                font-size: 2em;
            }
        }

        /* Animation delays */
        .video-card:nth-child(1) { animation-delay: 0.1s; }
        .video-card:nth-child(2) { animation-delay: 0.2s; }
        .video-card:nth-child(3) { animation-delay: 0.3s; }
        .video-card:nth-child(4) { animation-delay: 0.4s; }
        .video-card:nth-child(5) { animation-delay: 0.5s; }
        .video-card:nth-child(6) { animation-delay: 0.6s; }
        .video-card:nth-child(7) { animation-delay: 0.7s; }
        .video-card:nth-child(8) { animation-delay: 0.8s; }

        /* Classes utilitaires */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Améliorations d'accessibilité */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .keyboard-navigation *:focus {
            outline: 2px solid #e50914 !important;
            outline-offset: 2px !important;
        }

        /* Loading spinner */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #333;
            border-top: 2px solid #e50914;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        a {
            text-decoration: none;
        }
    </style>
</head>
<body>
    <!-- Skip link -->
    <a href="#main-content" class="skip-link">Aller au contenu principal</a>
    
    <!-- Header -->
    <?php include 'entete.php'; ?>

    <main id="main-content">
        <!-- Hero section -->
        <section class="hero-section" role="banner" aria-label="Contenu vedette">
            <div class="hero-content-container">
                <?php if (!empty($featured_video)): ?>
                    <a href="watch.php?id=<?php echo htmlspecialchars($featured_video['id']); ?>" 
                       class="featured-video" 
                       style="background-image: url('uploads/thumbnails/<?php echo htmlspecialchars($featured_video['thumbnail']); ?>');"
                       aria-label="Regarder la vidéo vedette : <?php echo htmlspecialchars($featured_video['title']); ?>">
                        <div class="featured-video-overlay">
                            <div class="featured-video-info">
                                <div class="popular-badge">
                                    <i class="fas fa-crown" aria-hidden="true"></i>
                                    <?php echo $strings['ved']; ?>
                                </div>
                                <h1><?php echo htmlspecialchars($featured_video['title']); ?></h1>
                                <p><?php echo htmlspecialchars($featured_video['description']); ?></p>
                                <span class="video-views">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                    <span class="sr-only">Nombre de vues :</span>
                                    <?php echo format_views($featured_video['views']); ?> vues
                                </span>
                            </div>
                        </div>
                    </a>
                <?php else: ?>
                    <div class="hero-text-content">
                        <h1>Plongez dans l'univers du Streaming !</h1>
                        <p>Découvrez une collection incroyable de vos films, séries, musiques et animés préférés. Nouveautés chaque semaine !</p>
                        <a href="catalogues.php" class="cta-button">Explorer le Catalogue</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section vidéos populaires -->
        <section class="video-section popular-videos">
            <h2 class="section-title"><?php echo $strings['pop']; ?></h2>
            <div class="video-grid">
                <?php if (!empty($popular_videos)): ?>
                    <?php foreach ($popular_videos as $video): ?>
                        <article class="video-card <?php echo ($video['id'] == $most_popular_video_id) ? 'most-popular' : ''; ?>">
                            <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" 
                               aria-label="Regarder <?php echo htmlspecialchars($video['title']); ?>">
                                <div class="video-image-container">
                                    <img 
                                        src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" 
                                        alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>"
                                        loading="lazy"
                                        onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjgwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDI4MCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyODAiIGhlaWdodD0iMTgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMjAgNzJIMTYwVjEwOEgxMjBWNzJaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xMzAgODBIMTUwVjg4SDEzMFY4MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTEzMCA5NkgxNTBWMTAwSDEzMFY5NloiIGZpbGw9IiM5OTkiLz4KPC9zdmc+'"
                                    >
                                    <div class="video-overlay"></div>
                                    <button class="play-button" aria-label="Lire la vidéo" tabindex="-1">
                                        <i class="fas fa-play" aria-hidden="true"></i>
                                    </button>
                                </div>
                                
                                <div class="video-card-info">
                                    <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                    <p><?php echo htmlspecialchars($video['description']); ?></p>
                                    
                                    <div class="video-meta">
                                        <span class="video-views">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                            <span class="sr-only">Nombre de vues :</span>
                                            <?php echo format_views($video['views']); ?>
                                        </span>
                                        <time class="video-date" datetime="<?php echo $video['uploaded_at']; ?>">
                                            <?php echo $video['time_ago']; ?>
                                        </time>
                                    </div>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-videos-message">Aucune vidéo populaire pour le moment.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section dernières vidéos -->
        <section class="video-section latest-videos">
            <h2 class="section-title"><?php echo $strings['last']; ?></h2>
            <div class="video-grid" id="latest-video-grid">
                <?php if (!empty($videos)): ?>
                    <?php foreach ($videos as $video): ?>
                        <article class="video-card">
                            <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" 
                               aria-label="Regarder <?php echo htmlspecialchars($video['title']); ?>">
                                <div class="video-image-container">
                                    <img 
                                        src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" 
                                        alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>"
                                        loading="lazy"
                                        onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjgwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDI4MCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyODAiIGhlaWdodD0iMTgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMjAgNzJIMTYwVjEwOEgxMjBWNzJaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xMzAgODBIMTUwVjg4SDEzMFY4MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTEzMCA5NkgxNTBWMTAwSDEzMFY5NloiIGZpbGw9IiM5OTkiLz4KPC9zdmc+'"
                                    >
                                    <div class="video-overlay"></div>
                                    <button class="play-button" aria-label="Lire la vidéo" tabindex="-1">
                                        <i class="fas fa-play" aria-hidden="true"></i>
                                    </button>
                                </div>
                                
                                <div class="video-card-info">
                                    <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                    <p><?php echo htmlspecialchars($video['description']); ?></p>
                                    
                                    <div class="video-meta">
                                        <span class="video-views">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                            <span class="sr-only">Nombre de vues :</span>
                                            <?php echo format_views($video['views']); ?>
                                        </span>
                                        <time class="video-date" datetime="<?php echo $video['uploaded_at']; ?>">
                                            <?php echo $video['time_ago']; ?>
                                        </time>
                                    </div>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-videos-message">
                        Aucune vidéo n'a encore été ajoutée. 
                        <?php if ($userRole === 'admin'): ?>
                            <a href="upload.php">Uploadez-en une via le tableau de bord admin</a> !
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($videos)): ?>
                <div class="load-more-button-container">
                    <button id="loadMoreButton" class="load-more-button" aria-label="Charger plus de vidéos">
                        <?php echo $strings['charg']; ?>
                    </button>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'footer.php' ; ?>

    <script>
        // Classe pour gérer l'interface d'accueil
        class HomeInterface {
            constructor() {
                this.init();
                this.setupEventListeners();
                this.setupAccessibility();
                this.setupAnimations();
            }

            init() {
                this.header = document.querySelector('header');
                this.loadMoreButton = document.getElementById('loadMoreButton');
                this.videoGrid = document.getElementById('latest-video-grid');
                this.offset = 8; // Commence après les 8 premières vidéos
            }

            setupEventListeners() {
                // Scroll header effect
                window.addEventListener('scroll', this.throttle(this.handleScroll.bind(this), 16));
                
                // Load more button
                if (this.loadMoreButton) {
                    this.loadMoreButton.addEventListener('click', this.handleLoadMore.bind(this));
                }
                
                // Menu utilisateur
                this.setupUserMenu();
                
                // Gestion des erreurs d'images
                this.setupImageErrorHandling();
                
                // Lazy loading
                this.setupLazyLoading();
            }

            setupAccessibility() {
                // Focus management
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Tab') {
                        document.body.classList.add('keyboard-navigation');
                    }
                });
                
                document.addEventListener('mousedown', () => {
                    document.body.classList.remove('keyboard-navigation');
                });

                // Keyboard shortcuts
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        // Fermer les menus ouverts
                        document.querySelectorAll('.dropdown-content').forEach(dropdown => {
                            dropdown.style.display = 'none';
                        });
                    }
                });
            }

            setupAnimations() {
                // Observer pour les animations au scroll
                if ('IntersectionObserver' in window) {
                    const animationObserver = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                entry.target.style.animationPlayState = 'running';
                            }
                        });
                    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

                    document.querySelectorAll('.video-card, .section-title').forEach(el => {
                        if (el.classList.contains('video-card')) {
                            el.style.animationPlayState = 'paused';
                        }
                        animationObserver.observe(el);
                    });
                }
            }

            handleScroll() {
                const scrollY = window.scrollY;
                if (scrollY > 50) {
                    this.header?.classList.add('scrolled');
                } else {
                    this.header?.classList.remove('scrolled');
                }
            }

            handleLoadMore() {
                if (this.loadMoreButton.disabled) return;
                
                // État de chargement
                this.loadMoreButton.innerHTML = '<span class="loading-spinner"></span><?php echo $strings['cha']; ?>...';
                this.loadMoreButton.disabled = true;
                
                // Simuler un appel AJAX (remplacer par vraie logique)
                fetch(`load_more_videos.php?offset=${this.offset}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Erreur réseau');
                        }
                        return response.json();
                    })
                    .then(videos => {
                        if (videos && videos.length > 0) {
                            videos.forEach((video, index) => {
                                const videoCard = this.createVideoCard(video, index);
                                this.videoGrid.appendChild(videoCard);
                            });
                            this.offset += videos.length;
                            
                            // Restaurer le bouton
                            this.loadMoreButton.innerHTML = '<?php echo $strings['charg']; ?>';
                            this.loadMoreButton.disabled = false;
                        } else {
                            // Plus de vidéos à charger
                            this.loadMoreButton.style.display = 'none';
                        }
                    })
                    .catch(error => {
                        console.error('Erreur lors du chargement:', error);
                        this.loadMoreButton.innerHTML = 'Erreur - Réessayer';
                        this.loadMoreButton.disabled = false;
                    });
            }

            createVideoCard(video, index) {
                const article = document.createElement('article');
                article.className = 'video-card';
                article.style.animationDelay = `${index * 0.1}s`;
                
                article.innerHTML = `
                    <a href="watch.php?id=${video.id}" aria-label="Regarder ${video.title}">
                        <div class="video-image-container">
                            <img 
                                src="uploads/thumbnails/${video.thumbnail}" 
                                alt="Miniature de ${video.title}"
                                loading="lazy"
                                onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjgwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDI4MCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyODAiIGhlaWdodD0iMTgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMjAgNzJIMTYwVjEwOEgxMjBWNzJaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xMzAgODBIMTUwVjg4SDEzMFY4MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTEzMCA5NkgxNTBWMTAwSDEzMFY5NloiIGZpbGw9IiM5OTkiLz4KPC9zdmc+'"
                            >
                            <div class="video-overlay"></div>
                            <button class="play-button" aria-label="Lire la vidéo" tabindex="-1">
                                <i class="fas fa-play" aria-hidden="true"></i>
                            </button>
                        </div>
                        
                        <div class="video-card-info">
                            <h3>${video.title}</h3>
                            <p>${video.description}</p>
                            
                            <div class="video-meta">
                                <span class="video-views">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                    <span class="sr-only">Nombre de vues :</span>
                                    ${this.formatViews(video.views)}
                                </span>
                                <time class="video-date" datetime="${video.uploaded_at}">
                                    ${video.time_ago || 'Récemment'}
                                </time>
                            </div>
                        </div>
                    </a>
                `;
                
                return article;
            }

            formatViews(views) {
                if (views >= 1000000) return Math.round(views / 1000000 * 10) / 10 + 'M';
                if (views >= 1000) return Math.round(views / 1000 * 10) / 10 + 'K';
                return new Intl.NumberFormat('fr-FR').format(views || 0);
            }

            setupUserMenu() {
                const userMenus = document.querySelectorAll('.user-menu');
                
                userMenus.forEach(menu => {
                    const button = menu.querySelector('button');
                    const dropdown = menu.querySelector('.dropdown-content');
                    
                    if (button && dropdown) {
                        button.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const isExpanded = button.getAttribute('aria-expanded') === 'true';
                            button.setAttribute('aria-expanded', !isExpanded);
                            dropdown.style.display = isExpanded ? 'none' : 'block';
                        });
                        
                        document.addEventListener('click', () => {
                            button.setAttribute('aria-expanded', 'false');
                            dropdown.style.display = 'none';
                        });
                    }
                });
            }

            setupImageErrorHandling() {
                document.querySelectorAll('img').forEach(img => {
                    img.addEventListener('error', function() {
                        if (!this.src.includes('data:image/svg+xml')) {
                            this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjgwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDI4MCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyODAiIGhlaWdodD0iMTgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMjAgNzJIMTYwVjEwOEgxMjBWNzJaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xMzAgODBIMTUwVjg4SDEzMFY4MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTEzMCA5NkgxNTBWMTAwSDEzMFY5NloiIGZpbGw9IiM5OTkiLz4KPC9zdmc+';
                            this.alt = 'Image non disponible';
                        }
                    });
                });
            }

            setupLazyLoading() {
                if ('IntersectionObserver' in window) {
                    const imageObserver = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                const img = entry.target;
                                if (img.dataset.src) {
                                    img.src = img.dataset.src;
                                    img.removeAttribute('data-src');
                                }
                                imageObserver.unobserve(img);
                            }
                        });
                    }, { rootMargin: '50px 0px' });

                    document.querySelectorAll('img[data-src]').forEach(img => {
                        imageObserver.observe(img);
                    });
                }
            }

            // Utilitaires
            throttle(func, limit) {
                let inThrottle;
                return function() {
                    const args = arguments;
                    const context = this;
                    if (!inThrottle) {
                        func.apply(context, args);
                        inThrottle = true;
                        setTimeout(() => inThrottle = false, limit);
                    }
                };
            }
        }

        // Initialisation
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                new HomeInterface();
            });
        } else {
            new HomeInterface();
        }
    </script>
</body>
</html>

