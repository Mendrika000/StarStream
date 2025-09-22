<?php
// catalogues_final.php
session_start();
require_once 'config.php';

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = $loggedIn ? $_SESSION["username"] : "Invité";
$userRole = $loggedIn ? $_SESSION["role"] : "guest";

// Paramètres de pagination et filtres améliorés
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$videos_per_page = isset($_GET['per_page']) && in_array($_GET['per_page'], [12, 24, 48]) ? intval($_GET['per_page']) : 12;
$sort_by = isset($_GET['sort']) && in_array($_GET['sort'], ['newest', 'oldest', 'most_viewed', 'title']) ? $_GET['sort'] : 'newest';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

$offset = ($page - 1) * $videos_per_page;

// Construction de la requête avec filtres
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search_query)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ?)";
    $search_param = "%{$search_query}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Définition de l'ordre
$order_clause = match($sort_by) {
    'oldest' => 'ORDER BY uploaded_at ASC',
    'most_viewed' => 'ORDER BY views DESC',
    'title' => 'ORDER BY title ASC',
    default => 'ORDER BY uploaded_at DESC'
};

// Compter le nombre total de vidéos
$count_sql = "SELECT COUNT(*) FROM videos {$where_clause}";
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

// Récupérer les vidéos avec filtres
$sql = "SELECT id, title, description, thumbnail, views, uploaded_at FROM videos {$where_clause} {$order_clause} LIMIT ? OFFSET ?";
$videos = [];

if ($stmt = $conn->prepare($sql)) {
    $all_params = array_merge($params, [$videos_per_page, $offset]);
    $all_param_types = $param_types . 'ii';
    
    if (!empty($all_params)) {
        $stmt->bind_param($all_param_types, ...$all_params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // Formatage de la date
        $row['formatted_date'] = date('d M Y', strtotime($row['uploaded_at']));
        $row['time_ago'] = time_elapsed_string($row['uploaded_at']);
        $videos[] = $row;
    }
    $stmt->close();
}

$conn->close();

// Fonction pour calculer le temps écoulé
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'an',
        'm' => 'mois',
        'w' => 'semaine',
        'd' => 'jour',
        'h' => 'heure',
        'i' => 'minute',
        's' => 'seconde',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? 'Il y a ' . implode(', ', $string) : 'À l\'instant';
}

// Fonction pour formater les vues
function format_views($views) {
    if ($views >= 1000000) {
        return round($views / 1000000, 1) . 'M';
    } elseif ($views >= 1000) {
        return round($views / 1000, 1) . 'K';
    }
    return number_format($views, 0, ',', ' ');
}

// Fonction helper pour construire les URLs
function build_url($new_params = []) {
    $current_params = $_GET;
    $params = array_merge($current_params, $new_params);
    
    // Nettoyer les paramètres vides
    $params = array_filter($params, function($value) {
        return $value !== '' && $value !== null;
    });
    
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Découvrez notre catalogue de vidéos avec des contenus variés et de qualité">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Catalogue de Vidéos - StarStream</title>
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    
    <style>
        /* Styles améliorés conservant le thème d'origine */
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

        /* Header amélioré */
    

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

        nav {
            display: flex;
            gap: 20px;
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

        /* Barre de recherche améliorée */
        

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

        /* Main content */
        main {
            padding-top: 100px;
            padding-left: 40px;
            padding-right: 40px;
            min-height: 100vh;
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

        h1 {
            font-size: 3.5em;
            margin-bottom: 30px;
            color: white;
            text-align: center;
            background: linear-gradient(135deg, #ffffff, #b3b3b3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Contrôles de vue et filtres */
        .view-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .filters {
            display: flex;
            gap: 16px;
            align-items: center;
        }

        .filter-select {
            background: #333;
            border: 1px solid #444;
            border-radius: 5px;
            padding: 8px 12px;
            color: #e5e5e5;
            font-size: 0.9em;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-select:focus {
            border-color: #e50914;
            outline: none;
        }

        /* Résultats de recherche */
        .search-results-info {
            margin-bottom: 20px;
            padding: 16px;
            background: #333;
            border-radius: 8px;
            border-left: 4px solid #e50914;
        }

        /* Grille de vidéos améliorée */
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
            height: 100%;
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

        .video-date {
            color: #b3b3b3;
            font-size: 0.8em;
        }

        /* Pagination améliorée */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 40px;
            gap: 10px;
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

        .pagination-ellipsis {
            color: #b3b3b3;
            padding: 0 8px;
        }

        /* États vides */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #b3b3b3;
            grid-column: 1 / -1;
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

        .empty-state-description {
            font-size: 1em;
            max-width: 400px;
            margin: 0 auto;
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

        /* Skeleton loader */
        .skeleton {
            background: linear-gradient(90deg, #333 25%, #444 50%, #333 75%);
            background-size: 200% 100%;
            animation: skeleton-loading 1.5s infinite;
        }

        @keyframes skeleton-loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Tooltips */
        .tooltip {
            position: absolute;
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.875rem;
            white-space: nowrap;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.2s ease;
            pointer-events: none;
        }

        .tooltip.visible {
            opacity: 1;
        }

        .tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 4px solid transparent;
            border-top-color: rgba(0, 0, 0, 0.9);
        }

        .tooltip.tooltip-bottom::after {
            top: -8px;
            border-top-color: transparent;
            border-bottom-color: rgba(0, 0, 0, 0.9);
        }

        /* Loading indicator */
        .loading-indicator {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            color: #b3b3b3;
            grid-column: 1 / -1;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #333;
            border-top: 3px solid #e50914;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 16px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive design */
        @media (max-width: 768px) {
            header {
                padding: 0 20px;
                width: calc(100% - 40px);
                flex-wrap: wrap;
                gap: 16px;
            }
            
            .search-bar {
                width: 100%;
                max-width: 300px;
            }
            
            nav {
                order: 3;
                width: 100%;
                justify-content: center;
            }
            
            main {
                padding: 100px 20px 20px;
            }
            
            .video-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
            
            .view-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filters {
                justify-content: center;
                flex-wrap: wrap;
            }
            
            h1 {
                font-size: 2.5em;
            }
        }

        @media (max-width: 480px) {
            .video-grid {
                grid-template-columns: 1fr;
            }
            
            .pagination {
                flex-wrap: wrap;
                gap: 8px;
            }
            
            .pagination a, .pagination span {
                min-width: 40px;
                height: 40px;
                font-size: 0.9em;
            }
        }

        /* Améliorations d'accessibilité */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* Focus visible pour les utilisateurs de clavier */
        .keyboard-navigation *:focus {
            outline: 2px solid #e50914 !important;
            outline-offset: 2px !important;
        }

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

        /* Animation delays pour les cartes */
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
    </style>
</head>
<body>
    <!-- Skip link pour l'accessibilité -->
    <a href="#main-content" class="skip-link">Aller au contenu principal</a>
    
    <!-- Header -->
    <?php include 'entete.php' ; ?>
    <!-- Contenu principal -->
    <main id="main-content">
        <h1><?php echo $strings['cat']; ?></h1>
        
        <!-- Contrôles de vue et filtres -->
        <div class="view-controls">
            <div class="filters">
                <label for="sort-select" class="sr-only"><?php echo $strings['sort_by']; ?></label>
                <select id="sort-select" class="filter-select" onchange="changeSort(this.value)">
                    <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>><?php echo $strings['rec']; ?></option>
                    <option value="oldest" <?php echo $sort_by === 'oldest' ? 'selected' : ''; ?>><?php echo $strings['anc']; ?></option>
                    <option value="most_viewed" <?php echo $sort_by === 'most_viewed' ? 'selected' : ''; ?>><?php echo $strings['vue']; ?></option>
                    <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>><?php echo $strings['tit']; ?></option>
                </select>
                
                <label for="per-page-select" class="sr-only">Vidéos par page</label>
                <select id="per-page-select" class="filter-select" onchange="changePerPage(this.value)">
                    <option value="12" <?php echo $videos_per_page === 12 ? 'selected' : ''; ?>><?php echo $strings['12']; ?></option>
                    <option value="24" <?php echo $videos_per_page === 24 ? 'selected' : ''; ?>><?php echo $strings['24']; ?></option>
                    <option value="48" <?php echo $videos_per_page === 48 ? 'selected' : ''; ?>><?php echo $strings['48']; ?></option>
                </select>
            </div>
        </div>
        
        <!-- Résultats de recherche -->
        <?php if (!empty($search_query)): ?>
            <div class="search-results-info">
                <p>
                    <strong><?php echo $total_videos; ?></strong> résultat<?php echo $total_videos > 1 ? 's' : ''; ?> 
                    pour "<em><?php echo htmlspecialchars($search_query); ?></em>"
                </p>
            </div>
        <?php endif; ?>
        
        <!-- Grille de vidéos -->
        <div class="video-grid">
            <?php if (count($videos) > 0): ?>
                <?php foreach ($videos as $index => $video): ?>
                    <a href="watch.php?id=<?php echo htmlspecialchars($video["id"]); ?>" class="video-card" aria-label="Regarder <?php echo htmlspecialchars($video['title']); ?>">
                        <div class="video-image-container">
                            <img 
                                src="uploads/thumbnails/<?php echo htmlspecialchars($video["thumbnail"]); ?>" 
                                alt="Miniature de <?php echo htmlspecialchars($video["title"]); ?>"
                                loading="lazy"
                                onerror="this.src='assets/images/placeholder-video.jpg'"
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
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-video-slash" aria-hidden="true"></i>
                    </div>
                    <h2 class="empty-state-title">
                        <?php if (!empty($search_query)): ?>
                            Aucun résultat trouvé
                        <?php else: ?>
                            Aucune vidéo disponible
                        <?php endif; ?>
                    </h2>
                    <p class="empty-state-description">
                        <?php if (!empty($search_query)): ?>
                            Essayez de modifier votre recherche ou explorez d'autres contenus.
                        <?php else: ?>
                            Revenez bientôt pour découvrir de nouveaux contenus !
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination améliorée -->
        <?php if ($total_pages > 1): ?>
            <nav class="pagination" role="navigation" aria-label="Navigation des pages">
                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                ?>
                
                <!-- Page précédente -->
                <?php if ($page > 1): ?>
                    <a href="<?php echo build_url(['page' => $page - 1]); ?>" aria-label="Page précédente">
                        <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        <?php echo $strings['next']; ?>
                    </a>
                <?php else: ?>
                    <span class="disabled" aria-label="Page précédente (indisponible)">
                        <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        <?php echo $strings['prev']; ?>
                    </span>
                <?php endif; ?>
                
                <!-- Première page -->
                <?php if ($start_page > 1): ?>
                    <a href="<?php echo build_url(['page' => 1]); ?>" aria-label="Aller à la première page">1</a>
                    <?php if ($start_page > 2): ?>
                        <span class="pagination-ellipsis" aria-hidden="true">...</span>
                    <?php endif; ?>
                <?php endif; ?>
                
                <!-- Pages autour de la page actuelle -->
                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current-page" aria-current="page" aria-label="Page actuelle, page <?php echo $i; ?>">
                            <?php echo $i; ?>
                        </span>
                    <?php else: ?>
                        <a href="<?php echo build_url(['page' => $i]); ?>" aria-label="Aller à la page <?php echo $i; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <!-- Dernière page -->
                <?php if ($end_page < $total_pages): ?>
                    <?php if ($end_page < $total_pages - 1): ?>
                        <span class="pagination-ellipsis" aria-hidden="true">...</span>
                    <?php endif; ?>
                    <a href="<?php echo build_url(['page' => $total_pages]); ?>" aria-label="Aller à la dernière page">
                        <?php echo $total_pages; ?>
                    </a>
                <?php endif; ?>
                
                <!-- Page suivante -->
                <?php if ($page < $total_pages): ?>
                    <a href="<?php echo build_url(['page' => $page + 1]); ?>" aria-label="Page suivante">
                        <?php echo $strings['next']; ?>
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <span class="disabled" aria-label="Page suivante (indisponible)">
                        <?php echo $strings['next']; ?>
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>

    <!-- Footer -->
<?php include 'footer.php' ; ?>

    <!-- JavaScript intégré -->
    <script>
        // Configuration et initialisation
        class VideoCatalog {
            constructor() {
                this.init();
                this.setupEventListeners();
                this.setupAccessibility();
            }

            init() {
                this.header = document.getElementById('header');
                this.searchInput = document.querySelector('input[name="search"]');
                this.sortSelect = document.getElementById('sort-select');
                this.perPageSelect = document.getElementById('per-page-select');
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
                    // Auto-submit après délai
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
                        this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzIwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDMyMCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIzMjAiIGhlaWdodD0iMTgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xNDQgNzJIMTc2VjEwOEgxNDRWNzJaIiBmaWxsPSIjNjY2Ii8+CjxwYXRoIGQ9Ik0xNTIgODBIMTY4Vjg4SDE1MlY4MFoiIGZpbGw9IiM5OTkiLz4KPHBhdGggZD0iTTE1MiA5NkgxNjhWMTAwSDE1MlY5NloiIGZpbGw9IiM5OTkiLz4KPC9zdmc+';
                        this.alt = 'Image non disponible';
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

            buildUrl(params) {
                const url = new URL(window.location);
                Object.keys(params).forEach(key => {
                    if (params[key] !== null && params[key] !== '') {
                        url.searchParams.set(key, params[key]);
                    } else {
                        url.searchParams.delete(key);
                    }
                });
                return url.toString();
            }
        }

        // Fonctions globales pour les selects
        function changeSort(sort) {
            const url = new URL(window.location);
            url.searchParams.set('sort', sort);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }
        
        function changePerPage(perPage) {
            const url = new URL(window.location);
            url.searchParams.set('per_page', perPage);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }

        // Initialisation
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                new VideoCatalog();
            });
        } else {
            new VideoCatalog();
        }
    </script>
</body>
</html>

