<?php
// genres_improved.php
session_start();
require_once 'config.php';
require_once 'lang.php';

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = $loggedIn ? $_SESSION["username"] : "Invité";
$userRole = $loggedIn ? $_SESSION["role"] : "guest";

$selected_genre_id = isset($_GET['genre_id']) ? intval($_GET['genre_id']) : 0;
$selected_genre_name = $strings['all_genres'];
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) && in_array($_GET['sort'], ['newest', 'oldest', 'most_viewed', 'title']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$videos_per_page = 12;
$offset = ($page - 1) * $videos_per_page;

$all_genres = [];
$videos = [];
$genre_counts = [];

// Récupérer tous les genres avec compteurs
if ($conn) {
    $sql_get_genres = "
        SELECT g.id, g.name, COUNT(vg.video_id) as video_count 
        FROM genres g 
        LEFT JOIN video_genres vg ON g.id = vg.genre_id 
        GROUP BY g.id, g.name 
        ORDER BY g.name ASC
    ";
    if ($stmt_get_genres = $conn->prepare($sql_get_genres)) {
        if ($stmt_get_genres->execute()) {
            $result_genres = $stmt_get_genres->get_result();
            while ($row = $result_genres->fetch_assoc()) {
                $all_genres[] = $row;
                if ($selected_genre_id == $row['id']) {
                    $selected_genre_name = htmlspecialchars($row['name']);
                }
            }
        }
        $stmt_get_genres->close();
    }
}

// Construction de la requête pour les vidéos
$where_conditions = [];
$params = [];
$param_types = '';

if ($selected_genre_id > 0) {
    $where_conditions[] = "vg.genre_id = ?";
    $params[] = $selected_genre_id;
    $param_types .= 'i';
}

if (!empty($search_query)) {
    $where_conditions[] = "(v.title LIKE ? OR v.description LIKE ?)";
    $search_param = "%{$search_query}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ss';
}

$join_clause = $selected_genre_id > 0 ? "JOIN video_genres vg ON v.id = vg.video_id" : "";
$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$order_clause = match($sort_by) {
    'oldest' => 'ORDER BY v.uploaded_at ASC',
    'most_viewed' => 'ORDER BY v.views DESC',
    'title' => 'ORDER BY v.title ASC',
    default => 'ORDER BY v.uploaded_at DESC'
};

// Compter le total
$count_sql = "SELECT COUNT(DISTINCT v.id) FROM videos v {$join_clause} {$where_clause}";
$total_videos = 0;

if ($stmt_count = $conn->prepare($count_sql)) {
    if (!empty($params)) {
        $stmt_count->bind_param($param_types, ...$params);
    }
    $stmt_count->execute();
    $stmt_count->bind_result($total_videos);
    $stmt_count->fetch();
    $stmt_count->close();
}

$total_pages = ceil($total_videos / $videos_per_page);

// Récupérer les vidéos
$sql_videos = "SELECT DISTINCT v.id, v.title, v.description, v.thumbnail, v.views, v.uploaded_at FROM videos v {$join_clause} {$where_clause} {$order_clause} LIMIT ? OFFSET ?";

if ($stmt_videos = $conn->prepare($sql_videos)) {
    $all_params = array_merge($params, [$videos_per_page, $offset]);
    $all_param_types = $param_types . 'ii';
    
    if (!empty($all_params)) {
        $stmt_videos->bind_param($all_param_types, ...$all_params);
    }
    
    $stmt_videos->execute();
    $result_videos = $stmt_videos->get_result();
    
    while ($row = $result_videos->fetch_assoc()) {
        $row['time_ago'] = time_elapsed_string($row['uploaded_at']);
        $videos[] = $row;
    }
    $stmt_videos->close();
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

function build_url($new_params = []) {
    $current_params = $_GET;
    $params = array_merge($current_params, $new_params);
    $params = array_filter($params, function($value) {
        return $value !== '' && $value !== null;
    });
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explorez nos vidéos par genre - <?php echo $selected_genre_name; ?>">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title><?php echo $strings['header_genres']; ?>  - StarStream</title>
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    
    <style>
        /* Styles de base conservant le thème d'origine */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #141414;
            color: #e5e5e5;
            line-height: 1.6;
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

        a{
            text-decoration:none;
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
            padding-top: 100px;
            opacity: 0;
            animation: fadeIn 1s ease-out forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Container principal */
        .genres-page-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            gap: 40px;
            padding: 40px 20px;
            min-height: calc(100vh - 200px);
        }

        /* Breadcrumbs */
        .breadcrumbs {
            margin-bottom: 30px;
            padding: 0 20px;
        }

        .breadcrumbs nav {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9em;
            color: #b3b3b3;
        }

        .breadcrumbs a {
            color: #e50914;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .breadcrumbs a:hover {
            color: #f40612;
        }

        .breadcrumb-separator {
            color: #666;
        }

        /* Sidebar améliorée */
        .genres-sidebar {
            flex: 0 0 280px;
            background-color: #222;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.6);
            padding: 0;
            height: fit-content;
            position: sticky;
            top: 120px;
            overflow: hidden;
        }

        .sidebar-header {
            background: linear-gradient(135deg, #e50914, #f40612);
            padding: 20px;
            text-align: center;
        }

        .sidebar-header h2 {
            color: white;
            font-size: 1.5em;
            margin: 0;
            font-weight: bold;
        }

        .genres-list {
            list-style: none;
            padding: 0;
            margin: 0;
            max-height: 60vh;
            overflow-y: auto;
        }

        .genres-list::-webkit-scrollbar {
            width: 6px;
        }

        .genres-list::-webkit-scrollbar-track {
            background: #333;
        }

        .genres-list::-webkit-scrollbar-thumb {
            background: #e50914;
            border-radius: 3px;
        }

        .genre-item {
            border-bottom: 1px solid #333;
        }

        .genre-item:last-child {
            border-bottom: none;
        }

        .genre-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background-color: transparent;
            color: #e5e5e5;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1em;
            position: relative;
        }

        .genre-link:hover {
            background-color: rgba(229, 9, 20, 0.1);
            color: white;
            padding-left: 25px;
        }

        .genre-link.active {
            background-color: #e50914;
            color: white;
            font-weight: bold;
        }

        .genre-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: white;
        }

        .genre-count {
            background: #333;
            color: #b3b3b3;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
        }

        .genre-link.active .genre-count {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        /* Contenu principal */
        .videos-grid-container {
            flex: 1;
            background-color: #222;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.6);
            padding: 0;
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, #333, #2a2a2a);
            padding: 30px;
            border-bottom: 1px solid #444;
        }

        .content-title {
            color: #e50914;
            font-size: 2.5em;
            margin: 0 0 15px 0;
            font-weight: bold;
        }

        .content-subtitle {
            color: #b3b3b3;
            font-size: 1.1em;
            margin: 0;
        }

        /* Contrôles et filtres */
        .content-controls {
            padding: 20px 30px;
            background: #2a2a2a;
            border-bottom: 1px solid #444;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .search-in-genre {
            display: flex;
            background: #333;
            border: 1px solid #444;
            border-radius: 8px;
            overflow: hidden;
            width: 300px;
        }

        .search-in-genre input {
            background: transparent;
            border: none;
            padding: 10px 15px;
            color: #e5e5e5;
            flex: 1;
            outline: none;
        }

        .search-in-genre button {
            background: #e50914;
            border: none;
            padding: 10px 15px;
            color: white;
            cursor: pointer;
        }

        .sort-controls {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .sort-select {
            background: #333;
            border: 1px solid #444;
            border-radius: 6px;
            padding: 8px 12px;
            color: #e5e5e5;
            cursor: pointer;
        }

        /* Grille de vidéos */
        .video-content {
            padding: 30px;
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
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

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            height: 44px;
            padding: 0 15px;
            border: 1px solid #444;
            border-radius: 5px;
            text-decoration: none;
            color: #e5e5e5;
            background-color: #333;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .pagination a:hover:not(.disabled) {
            background-color: #e50914;
            border-color: #e50914;
            color: white;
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

        /* États vides */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #b3b3b3;
        }

        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state-title {
            font-size: 1.5em;
            font-weight: 600;
            color: #e5e5e5;
            margin-bottom: 16px;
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

        /* Responsive */
        @media (max-width: 768px) {
            header {
                padding: 0 20px;
                width: calc(100% - 40px);
                flex-wrap: wrap;
            }

            .genres-page-container {
                flex-direction: column;
                gap: 20px;
                padding: 20px;
            }

            .genres-sidebar {
                flex: none;
                position: static;
                width: 100%;
            }

            .genres-list {
                max-height: 200px;
            }

            .video-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }

            .content-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .search-in-genre {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .video-grid {
                grid-template-columns: 1fr;
            }

            .content-title {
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
        .video-card:nth-child(9) { animation-delay: 0.9s; }
        .video-card:nth-child(10) { animation-delay: 1.0s; }
        .video-card:nth-child(11) { animation-delay: 1.1s; }
        .video-card:nth-child(12) { animation-delay: 1.2s; }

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
    </style>
</head>
<body>
    <!-- Skip link -->
    <a href="#main-content" class="skip-link">Aller au contenu principal</a>
    
    <!-- Header -->
    <?php include 'entete.php'; ?>

    <!-- Breadcrumbs -->
    

    <main class="genres-page-container" id="main-content">
        <!-- Sidebar des genres -->
        <aside class="genres-sidebar" role="complementary" aria-label="Navigation par genres">
            <div class="sidebar-header">
                <h2><?php echo $strings['explor']; ?></h2>
            </div>
            
            <ul class="genres-list" role="list">
                <li class="genre-item">
                    <a href="genres.php" 
                       class="genre-link <?php echo ($selected_genre_id == 0) ? 'active' : ''; ?>"
                       <?php echo ($selected_genre_id == 0) ? 'aria-current="page"' : ''; ?>>
                        <span><?php echo $strings['all_genres']; ?></span>
                        <span class="genre-count"><?php echo array_sum(array_column($all_genres, 'video_count')); ?></span>
                    </a>
                </li>
                <?php if (!empty($all_genres)): ?>
                    <?php foreach ($all_genres as $genre): ?>
                        <li class="genre-item">
                            <a href="genres.php?genre_id=<?php echo htmlspecialchars($genre['id']); ?>" 
                               class="genre-link <?php echo ($selected_genre_id == $genre['id']) ? 'active' : ''; ?>"
                               <?php echo ($selected_genre_id == $genre['id']) ? 'aria-current="page"' : ''; ?>>
                                <span><?php echo htmlspecialchars($genre['name']); ?></span>
                                <span class="genre-count"><?php echo $genre['video_count']; ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="genre-item">
                        <span class="genre-link" style="color: #aaa; font-style: italic;">Aucun genre trouvé</span>
                    </li>
                <?php endif; ?>
            </ul>
        </aside>

        <!-- Contenu principal -->
        <section class="videos-grid-container" role="main">
            <div class="content-header">
                <h1 class="content-title"><?php echo htmlspecialchars($selected_genre_name); ?></h1>
                <p class="content-subtitle">
                    <?php echo $total_videos; ?> <?php echo $strings['vid']; ?><?php echo $total_videos > 1 ? 's' : ''; ?> <?php echo $strings['disp']; ?><?php echo $total_videos > 1 ? 's' : ''; ?>
                </p>
            </div>

            <div class="content-controls">
                <form class="search-in-genre" method="GET" action="">
                    <input type="hidden" name="genre_id" value="<?php echo $selected_genre_id; ?>">
                    <input 
                        type="search" 
                        name="search" 
                        placeholder="<?php echo $strings['search_placeholder']; ?>"
                        value="<?php echo htmlspecialchars($search_query); ?>"
                        aria-label="Rechercher dans le genre <?php echo $selected_genre_name; ?>"
                    >
                    <button type="submit" aria-label="Lancer la recherche">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <div class="sort-controls">
                    <label for="sort-select" class="sr-only"><?php echo $strings['sort_by']; ?></label>
                    <select id="sort-select" class="sort-select" onchange="changeSort(this.value)">
                        <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>><?php echo $strings['rec']; ?></option>
                        <option value="oldest" <?php echo $sort_by === 'oldest' ? 'selected' : ''; ?>><?php echo $strings['anc']; ?></option>
                        <option value="most_viewed" <?php echo $sort_by === 'most_viewed' ? 'selected' : ''; ?>><?php echo $strings['vue']; ?></option>
                        <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>><?php echo $strings['tit']; ?></option>
                    </select>
                </div>
            </div>

            <div class="video-content">
                <?php if (!empty($videos)): ?>
                    <div class="video-grid">
                        <?php foreach ($videos as $video): ?>
                            <article class="video-card">
                                <a href="watch.php?id=<?php echo htmlspecialchars($video['id']); ?>" 
                                   aria-label="Regarder <?php echo htmlspecialchars($video['title']); ?>">
                                    <div class="video-image-container">
                                        <img 
                                            src="uploads/thumbnails/<?php echo htmlspecialchars($video['thumbnail']); ?>" 
                                            alt="Miniature de <?php echo htmlspecialchars($video['title']); ?>"
                                            loading="lazy"
                                            onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjgwIiBoZWlnaHQ9IjE2MCIgdmlld0JveD0iMCAwIDI4MCAxNjAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyODAiIGhlaWdodD0iMTYwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMjAgNjBIMTYwVjEwMEgxMjBWNjBaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xMzAgNzBIMTUwVjc4SDEzMFY3MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTEzMCA4NkgxNTBWOTBIMTMwVjg2WiIgZmlsbD0iIzk5OSIvPgo8L3N2Zz4='"
                                        >
                                        <div class="video-overlay"></div>
                                        <button class="play-button" aria-label="Lire la vidéo" tabindex="-1">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </div>
                                    
                                    <div class="video-card-info">
                                        <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                                        <p><?php echo htmlspecialchars($video['description']); ?></p>
                                        
                                        <div class="video-meta">
                                            <span class="video-views">
                                                <i class="fas fa-eye"></i>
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
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav class="pagination" role="navigation" aria-label="Navigation des pages">
                            <?php if ($page > 1): ?>
                                <a href="<?php echo build_url(['page' => $page - 1]); ?>" aria-label="Page précédente">
                                    <i class="fas fa-chevron-left"></i> <?php echo $strings['prev']; ?>
                                </a>
                            <?php else: ?>
                                <span class="disabled" aria-label="Page précédente (indisponible)">
                                    <i class="fas fa-chevron-left"></i> <?php echo $strings['prev']; ?>
                                </span>
                            <?php endif; ?>

                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++):
                            ?>
                                <?php if ($i == $page): ?>
                                    <span class="current-page" aria-current="page"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="<?php echo build_url(['page' => $i]); ?>"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="<?php echo build_url(['page' => $page + 1]); ?>" aria-label="Page suivante">
                                    <?php echo $strings['next']; ?> <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled" aria-label="Page suivante (indisponible)">
                                    <?php echo $strings['next']; ?> <i class="fas fa-chevron-right"></i>
                                </span>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-video-slash"></i>
                        </div>
                        <h2 class="empty-state-title">
                            <?php if (!empty($search_query)): ?>
                                Aucun résultat trouvé
                            <?php else: ?>
                                Aucune vidéo dans ce genre
                            <?php endif; ?>
                        </h2>
                        <p>
                            <?php if (!empty($search_query)): ?>
                                Essayez de modifier votre recherche ou explorez d'autres genres.
                            <?php else: ?>
                                Revenez bientôt pour découvrir de nouveaux contenus !
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include 'footer.php' ; ?>

    <script>
        // Classe pour gérer l'interface des genres
        class GenresInterface {
            constructor() {
                this.init();
                this.setupEventListeners();
                this.setupAccessibility();
            }

            init() {
                this.header = document.querySelector('header');
                this.searchInput = document.querySelector('input[name="search"]');
                this.sortSelect = document.getElementById('sort-select');
                this.searchTimeout = null;
            }

            setupEventListeners() {
                // Scroll header effect
                window.addEventListener('scroll', this.throttle(this.handleScroll.bind(this), 16));
                
                // Search avec debounce
                if (this.searchInput) {
                    this.searchInput.addEventListener('input', this.debounce(this.handleSearch.bind(this), 300));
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
                    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                        e.preventDefault();
                        this.searchInput?.focus();
                    }
                });
            }

            handleScroll() {
                const scrollY = window.scrollY;
                if (scrollY > 50) {
                    this.header?.classList.add('scrolled');
                } else {
                    this.header?.classList.remove('scrolled');
                }
            }

            handleSearch(e) {
                const query = e.target.value.trim();
                if (query.length >= 2 || query.length === 0) {
                    clearTimeout(this.searchTimeout);
                    this.searchTimeout = setTimeout(() => {
                        e.target.form.submit();
                    }, 1000);
                }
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
                            this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjgwIiBoZWlnaHQ9IjE2MCIgdmlld0JveD0iMCAwIDI4MCAxNjAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyODAiIGhlaWdodD0iMTYwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMjAgNjBIMTYwVjEwMEgxMjBWNjBaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xMzAgNzBIMTUwVjc4SDEzMFY3MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTEzMCA4NkgxNTBWOTBIMTMwVjg2WiIgZmlsbD0iIzk5OSIvPgo8L3N2Zz4=';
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
            debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }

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

        // Fonction globale pour le tri
        function changeSort(sort) {
            const url = new URL(window.location);
            url.searchParams.set('sort', sort);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }

        // Initialisation
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                new GenresInterface();
            });
        } else {
            new GenresInterface();
        }
    </script>
</body>
</html>

