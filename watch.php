<?php
// watch.php
// Définir le titre de la page AVANT d'inclure le header
$pageTitle = "Regarder la vidéo";

// S'assure que la session est démarrée UNIQUEMENT si elle ne l'est pas déjà
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Assurez-vous que config.php est inclus ici si toutes les pages en ont besoin pour la connexion à la BD et autres globales.
// Cela évite de devoir l'inclure dans chaque fichier de page.
require_once 'config.php'; 

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = $loggedIn ? htmlspecialchars($_SESSION["username"]) : "Invité";
$userRole = $loggedIn ? htmlspecialchars($_SESSION["role"]) : "guest";
$user_id = $loggedIn ? $_SESSION["id"] : null; // Récupère l'ID de l'utilisateur si connecté

$video = null;
$video_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_favorite = false; // Variable pour savoir si la vidéo est en favori
$comment_err = ""; // Pour les erreurs de commentaire

// Variables pour les réactions (initialisées à partir de la DB ou par défaut)
$user_reaction = null; // 'like' ou 'dislike' si l'utilisateur a réagi
$likes_count = 0;
$dislikes_count = 0;

// Variables pour les séries
$series_info = null;
$videos_in_series = [];

// Variables pour les vidéos similaires par genre
$related_videos = []; 
$current_video_genre_ids = [];

// Variables pour la navigation Précédent/Suivant
$prev_video_id = null;
$next_video_id = null;

// NOUVEAU: Variables pour la notation par étoiles
$user_rating = 0; // Note de l'utilisateur pour cette vidéo, 0 si non noté
$average_rating = 0;
$rating_count = 0;

// NOUVEAU: Tableau pour stocker les IDs des vidéos déjà regardées par l'utilisateur connecté (pour le bouton Suivant)
$watched_video_ids = []; 
// NOUVEAU: Tableau pour stocker l'historique complet avec timestamps (pour le bouton Précédent)
$user_full_history = []; 

function getCommentReactionCount($conn, $comment_id, $type) {
    $count = 0;
    if ($conn instanceof mysqli) {
        $sql = "SELECT COUNT(*) FROM comment_reactions WHERE comment_id = ? AND type = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("is", $comment_id, $type);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();
        }
    }
    return $count;
}

if ($loggedIn && ($conn instanceof mysqli)) {
    // Récupération des IDs des vidéos regardées pour le bouton "Suivant" et l'autoplay
    $sql_watched = "SELECT video_id FROM user_history WHERE user_id = ?";
    if ($stmt_watched = $conn->prepare($sql_watched)) {
        $stmt_watched->bind_param("i", $user_id);
        $stmt_watched->execute();
        $result_watched = $stmt_watched->get_result();
        while ($row = $result_watched->fetch_assoc()) {
            $watched_video_ids[] = $row['video_id'];
        }
        $stmt_watched->close();
    }

    // NOUVEAU: Récupération de l'historique complet avec les timestamps pour le bouton "Précédent"
    $sql_full_history = "SELECT video_id, viewed_at FROM user_history WHERE user_id = ? ORDER BY viewed_at DESC";
    if ($stmt_full_history = $conn->prepare($sql_full_history)) {
        $stmt_full_history->bind_param("i", $user_id);
        $stmt_full_history->execute();
        $result_full_history = $stmt_full_history->get_result();
        while ($row = $result_full_history->fetch_assoc()) {
            $user_full_history[] = $row;
        }
        $stmt_full_history->close();
    }
}


// --- DÉBUT : Récupération des informations de la vidéo, gestion des vues, historique et SÉRIES ---
if ($video_id > 0) {
    $sql = "SELECT v.id, v.title, v.description, v.filename, v.views, v.uploaded_at, v.series_id, s.name AS series_name, v.thumbnail
            FROM videos v
            LEFT JOIN series s ON v.series_id = s.id
            WHERE v.id = ?";
    if (!($conn instanceof mysqli)) {
        echo "<p class='error-message'>Erreur de connexion à la base de données. Impossible de récupérer les informations de la vidéo.</p>";
        $video = null;
    } else {
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $video_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows == 1) {
                    $video = $result->fetch_assoc();
                    $pageTitle = htmlspecialchars($video['title']); // Définir le titre de la page avec le titre de la vidéo

                    // Incrémenter le nombre de vues
                    $sql_update_views = "UPDATE videos SET views = views + 1 WHERE id = ?";
                    if ($stmt_update_views = $conn->prepare($sql_update_views)) {
                        $stmt_update_views->bind_param("i", $video_id);
                        $stmt_update_views->execute();
                        $stmt_update_views->close();
                    }

                    // Ajouter à l'historique de l'utilisateur si connecté
                    if ($loggedIn) {
                        $sql_history = "INSERT INTO user_history (user_id, video_id, viewed_at) VALUES (?, ?, NOW())
                                        ON DUPLICATE KEY UPDATE viewed_at = NOW()";
                        if ($stmt_history = $conn->prepare($sql_history)) {
                            $stmt_history->bind_param("ii", $user_id, $video_id);
                            $stmt_history->execute();
                            $stmt_history->close();
                        }
                    }

                    // Vérifier si la vidéo est dans les favoris de l'utilisateur
                    if ($loggedIn) {
                        $sql_check_favorite = "SELECT id FROM user_favorites WHERE user_id = ? AND video_id = ?";
                        if ($stmt_fav = $conn->prepare($sql_check_favorite)) {
                            $stmt_fav->bind_param("ii", $user_id, $video_id);
                            $stmt_fav->execute();
                            $stmt_fav->store_result();
                            if ($stmt_fav->num_rows > 0) {
                                $is_favorite = true;
                            }
                            $stmt_fav->close();
                        }
                    }

                    // --- Récupérer les informations de la série et les autres vidéos de la série ---
                    if (!empty($video['series_id'])) {
                        $series_info = ['id' => $video['series_id'], 'name' => $video['series_name']];

                        // Récupère toutes les vidéos de la série pour la navigation et l'affichage
                        $sql_series_videos = "SELECT id, title, thumbnail FROM videos WHERE series_id = ? ORDER BY id ASC";
                        if ($stmt_series = $conn->prepare($sql_series_videos)) {
                            $stmt_series->bind_param("i", $video['series_id']);
                            if ($stmt_series->execute()) {
                                $result_series_videos = $stmt_series->get_result();
                                while ($row = $result_series_videos->fetch_assoc()) {
                                    $videos_in_series[] = $row;
                                }
                                
                                // Déterminer l'épisode précédent dans la série (MODIFIÉ)
                                $current_video_index = array_search($video_id, array_column($videos_in_series, 'id'));
                                if ($current_video_index !== false) {
                                    if ($current_video_index > 0) {
                                        $prev_video_id = $videos_in_series[$current_video_index - 1]['id']; // Précédent dans la série
                                    }
                                    
                                    // NOUVEAU: Logique pour next_video_id dans une série, en priorisant les non-vus
                                    for ($i = $current_video_index + 1; $i < count($videos_in_series); $i++) {
                                        if (!in_array($videos_in_series[$i]['id'], $watched_video_ids)) {
                                            $next_video_id = $videos_in_series[$i]['id'];
                                            break; // Trouvé le prochain épisode non vu
                                        }
                                    }
                                    // Si toutes les vidéos suivantes sont vues, ou pas de vidéo suivante,
                                    // on ne change pas $next_video_id, il sera géré par les vidéos similaires ou restera null.
                                }
                            }
                            $stmt_series->close();
                        }
                    }

                    // NOUVEAU: Si aucun précédent de série trouvé, chercher dans l'historique
                    if ($prev_video_id === null && $loggedIn && !empty($user_full_history)) {
                        $found_current_video_in_history = false;
                        foreach ($user_full_history as $index => $history_item) {
                            if ($history_item['video_id'] == $video_id) {
                                $found_current_video_in_history = true;
                                // L'élément *après* la vidéo actuelle dans la liste ORDER BY DESC est la vidéo regardée précédemment
                                if (isset($user_full_history[$index + 1])) {
                                    $prev_video_id = $user_full_history[$index + 1]['video_id'];
                                }
                                break;
                            }
                        }
                    }


                    // Récupérer les genres de la vidéo actuelle
                    $sql_get_video_genres = "SELECT genre_id FROM video_genres WHERE video_id = ?";
                    if ($stmt_get_genres = $conn->prepare($sql_get_video_genres)) {
                        $stmt_get_genres->bind_param("i", $video_id);
                        if ($stmt_get_genres->execute()) {
                            $result_genres = $stmt_get_genres->get_result();
                            while ($row = $result_genres->fetch_assoc()) {
                                $current_video_genre_ids[] = $row['genre_id'];
                            }
                        }
                        $stmt_get_genres->close();
                    }

                } else {
                    $video = null; // Vidéo non trouvée
                }
                $result->free();
            } else {
                echo "<p class='error-message'>Erreur lors de la récupération des informations de la vidéo : " . $stmt->error . "</p>";
            }
            $stmt->close();
        } else {
            echo "<p class='error-message'>Erreur de préparation de la requête pour la vidéo : " . $conn->error . "</p>";
        }
    }
} else {
    echo "<p class='error-message'>Aucun ID de vidéo fourni.</p>";
}
// --- FIN : Récupération des informations de la vidéo et gestion des vues et historique ---


// --- DÉBUT : Récupération des réactions (Likes/Dislikes) initiales ---
if ($video_id > 0 && ($conn instanceof mysqli)) {
    // Compter les likes et dislikes
    $sql_count_reactions = "SELECT type, COUNT(*) as count FROM reactions WHERE video_id = ? GROUP BY type";
    if ($stmt_count = $conn->prepare($sql_count_reactions)) {
        $stmt_count->bind_param("i", $video_id);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        while ($row = $result_count->fetch_assoc()) {
            if ($row['type'] == 'like') {
                $likes_count = $row['count'];
            } elseif ($row['type'] == 'dislike') {
                $dislikes_count = $row['count'];
            }
        }
        $stmt_count->close();
    }

    // Vérifier la réaction de l'utilisateur connecté
    if ($loggedIn) {
        $sql_user_reaction = "SELECT type FROM reactions WHERE user_id = ? AND video_id = ?";
        if ($stmt_user_reaction = $conn->prepare($sql_user_reaction)) {
            $stmt_user_reaction->bind_param("ii", $user_id, $video_id);
            $stmt_user_reaction->execute();
            $result_user_reaction = $stmt_user_reaction->get_result();
            if ($result_user_reaction->num_rows == 1) {
                $row = $result_user_reaction->fetch_assoc();
                $user_reaction = $row['type'];
            }
            $stmt_user_reaction->close();
        }
    }

    // NOUVEAU: Récupérer la note de l'utilisateur et la note moyenne pour la vidéo
    if ($loggedIn) {
        $sql_user_rating = "SELECT rating FROM video_ratings WHERE user_id = ? AND video_id = ?";
        if ($stmt_user_rating = $conn->prepare($sql_user_rating)) {
            $stmt_user_rating->bind_param("ii", $user_id, $video_id);
            $stmt_user_rating->execute();
            $result_user_rating = $stmt_user_rating->get_result();
            if ($result_user_rating->num_rows == 1) {
                $row = $result_user_rating->fetch_assoc();
                $user_rating = $row['rating'];
            }
            $stmt_user_rating->close();
        }
    }

    $sql_avg_rating = "SELECT AVG(rating) as avg_rating, COUNT(rating) as num_ratings FROM video_ratings WHERE video_id = ?";
    if ($stmt_avg_rating = $conn->prepare($sql_avg_rating)) {
        $stmt_avg_rating->bind_param("i", $video_id);
        $stmt_avg_rating->execute();
        $result_avg_rating = $stmt_avg_rating->get_result();
        if ($result_avg_rating->num_rows == 1) {
            $row = $result_avg_rating->fetch_assoc();
            $average_rating = round($row['avg_rating'], 1); // Arrondir à 1 décimale
            $rating_count = $row['num_ratings'];
        }
        $stmt_avg_rating->close();
    }
}
// --- FIN : Récupération des réactions initiales et des notes ---

// Récupération des vidéos du même genre (si des genres sont associés à la vidéo actuelle)
// Ce bloc est exécuté si la vidéo est trouvée et ses genres récupérés
if (!empty($current_video_genre_ids) && ($conn instanceof mysqli)) {
    // Crée une chaîne de placeholders pour les genres (ex: ?, ?, ?)
    $placeholders = implode(',', array_fill(0, count($current_video_genre_ids), '?'));

    // Sélectionne les vidéos qui ont au moins un genre en commun avec la vidéo actuelle,
    // et exclut la vidéo actuelle elle-même.
    // Utilise DISTINCT pour éviter les doublons si une vidéo a plusieurs genres en commun.
    $sql_related_videos = "SELECT DISTINCT v.id, v.title, v.thumbnail, v.views
                           FROM videos v
                           JOIN video_genres vg ON v.id = vg.video_id
                           WHERE vg.genre_id IN ($placeholders) AND v.id != ? AND (v.series_id IS NULL OR v.series_id != ?)
                           ORDER BY v.uploaded_at DESC
                           LIMIT 10"; // Limite à 10 vidéos pour la sidebar

    if ($stmt_related = $conn->prepare($sql_related_videos)) {
        // Crée une chaîne de types pour bind_param (ex: 'iii' pour 3 IDs entiers)
        $types = str_repeat("i", count($current_video_genre_ids)) . "ii"; // + 'i' pour le video_id final et + 'i' pour le series_id

        // Fusionne les IDs des genres avec l'ID de la vidéo actuelle et l'ID de la série pour bind_param
        $params = array_merge($current_video_genre_ids, [$video_id, $video['series_id']]);

        // Appel dynamique de bind_param avec call_user_func_array
        $stmt_related->bind_param($types, ...$params);

        if ($stmt_related->execute()) {
            $result_related = $stmt_related->get_result();
            $temp_related_videos = [];
            while ($row = $result_related->fetch_assoc()) {
                $temp_related_videos[] = $row;
            }
            $stmt_related->close();

            // NOUVEAU: Filtrer les vidéos liées pour trouver le prochain non vu, si $next_video_id est toujours null
            if ($next_video_id === null) {
                $found_unwatched_related = false;
                foreach ($temp_related_videos as $related_vid) {
                    if (!in_array($related_vid['id'], $watched_video_ids)) {
                        $next_video_id = $related_vid['id'];
                        $found_unwatched_related = true;
                        break;
                    }
                }
                
                // Si toutes les vidéos liées sont déjà vues, ou s'il n'y a que des vidéos vues,
                // alors on prend la première vidéo liée quand même (fallback)
                if (!$found_unwatched_related && !empty($temp_related_videos)) {
                    $next_video_id = $temp_related_videos[0]['id'];
                }
            }
            $related_videos = $temp_related_videos; // Stocke toutes les vidéos liées pour l'affichage, même les vues

        } else {
            error_log("Erreur lors de la récupération des vidéos similaires : " . $stmt_related->error);
        }
    } else {
        error_log("Erreur de préparation de la requête pour les vidéos similaires : " . $conn->error);
    }
}


// --- Traitement des commentaires: Suppression du POST direct ici, sera géré par AJAX ---
// La récupération des commentaires reste ici pour l'affichage initial
$comments = [];
if ($video_id > 0 && ($conn instanceof mysqli)) {
    // MODIFICATION ICI: Ajouter l'ID du commentaire (c.id) et l'ID de l'utilisateur (u.id) pour les actions d'édition/suppression
    $sql_get_comments = "SELECT c.id AS comment_id, c.comment_text, c.created_at, u.id AS user_comment_id, u.username, u.profile_picture
                         FROM comments c
                         JOIN users u ON c.user_id = u.id
                         WHERE c.video_id = ? 
                         ORDER BY c.created_at DESC";
    if ($stmt_get_comments = $conn->prepare($sql_get_comments)) {
        $stmt_get_comments->bind_param("i", $video_id);
        if ($stmt_get_comments->execute()) {
            $result_comments = $stmt_get_comments->get_result();
            while ($row = $result_comments->fetch_assoc()) {
                $comments[] = $row;
            }
        }
        $stmt_get_comments->close();
    }
}

function format_views($views) {
    if ($views >= 1000000) return round($views / 1000000, 1) . 'M';
    if ($views >= 1000) return round($views / 1000, 1) . 'K';
    return number_format($views, 0, ',', ' ');
}
// --- FIN : Traitement des commentaires ---
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title><?php echo $video ? htmlspecialchars($video['title']) : "Vidéo non trouvée"; ?> StarStream</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    
    <style>
        /* Variables CSS pour une meilleure cohérence */
        :root {
            --primary-red: #e50914;
            --primary-red-hover: #ff0b16;
            --dark-bg: #000;
            --secondary-bg: #222;
            --tertiary-bg: #2a2a2a;
            --card-bg: #333;
            --text-primary: #e5e5e5;
            --text-secondary: #ccc;
            --text-muted: #aaa;
            --border-color: #444;
            --success-color: #4CAF50;
            --error-color: #f44336;
            --warning-color: #ff9800;
            --shadow-light: 0 2px 10px rgba(0,0,0,0.3);
            --shadow-medium: 0 4px 20px rgba(0,0,0,0.4);
            --shadow-heavy: 0 8px 30px rgba(0,0,0,0.5);
            --transition-fast: 0.2s ease;
            --transition-medium: 0.3s ease;
            --transition-slow: 0.5s ease;
            --border-radius: 8px;
            --border-radius-small: 5px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--dark-bg) 0%, var(--secondary-bg) 100%);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
            padding-top: 80px;
        }

        /* Animation d'entrée améliorée */
        main {
            opacity: 0;
            transform: translateY(20px);
            animation: slideInFade 0.8s ease-out forwards;
        }

        @keyframes slideInFade {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Container principal amélioré */
        .video-container {
            display: flex;
            gap: 30px;
            padding: 30px;
            max-width: 1400px;
            margin: 0 auto;
            min-height: calc(100vh - 80px);
        }

        /* Lecteur vidéo amélioré */
        .video-player-wrapper {
            flex: 2;
            background: var(--tertiary-bg);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            transition: transform var(--transition-medium);
        }

        .video-player-wrapper:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.6);
        }

        video {
            width: 100%;
            height: auto;
            max-height: 70vh;
            background: var(--dark-bg);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        /* Détails vidéo améliorés */
        .video-details {
            padding: 25px;
            background: linear-gradient(180deg, var(--tertiary-bg) 0%, var(--card-bg) 100%);
        }

        .video-details h1 {
            font-size: 2.2em;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--text-primary);
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            line-height: 1.2;
        }

        .series-tag {
            background: linear-gradient(45deg, var(--primary-red), var(--primary-red-hover));
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: var(--shadow-light);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .video-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            font-size: 1em;
            color: var(--text-muted);
            flex-wrap: wrap;
        }

        .video-meta i {
            color: var(--primary-red);
            margin-right: 5px;
        }

        .video-description {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--primary-red);
            margin-bottom: 25px;
            line-height: 1.7;
            backdrop-filter: blur(5px);
        }

        /* Boutons de navigation améliorés */
        .video-navigation-buttons {
            display: flex;
            gap: 15px;
            margin: 20px 25px;
            justify-content: center;
        }

        .nav-button {
            background: linear-gradient(45deg, var(--primary-red), var(--primary-red-hover));
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all var(--transition-medium);
            box-shadow: var(--shadow-light);
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .nav-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left var(--transition-slow);
        }

        .nav-button:hover::before {
            left: 100%;
        }

        .nav-button:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 25px rgba(229, 9, 20, 0.4);
        }

        .nav-button.disabled {
            background: var(--border-color);
            cursor: not-allowed;
            opacity: 0.6;
        }

        .nav-button.disabled:hover {
            transform: none;
            box-shadow: var(--shadow-light);
        }

        /* Actions vidéo améliorées */
        .video-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .action-button {
            background: var(--card-bg);
            color: var(--text-primary);
            border: 2px solid var(--border-color);
            padding: 12px 20px;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all var(--transition-medium);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1em;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .action-button::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: radial-gradient(circle, rgba(229, 9, 20, 0.3) 0%, transparent 70%);
            transition: all var(--transition-medium);
            transform: translate(-50%, -50%);
            border-radius: 50%;
        }

        .action-button:hover::before {
            width: 300px;
            height: 300px;
        }

        .action-button:hover {
            border-color: var(--primary-red);
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        .favorite-button.active {
            background: linear-gradient(45deg, var(--primary-red), var(--primary-red-hover));
            border-color: var(--primary-red);
            color: white;
            box-shadow: 0 0 20px rgba(229, 9, 20, 0.3);
        }

        /* Boutons de réaction améliorés */
        .reaction-button {
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            color: var(--text-primary);
            padding: 10px 16px;
            border-radius: var(--border-radius);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all var(--transition-medium);
            font-size: 0.95em;
            position: relative;
            overflow: hidden;
        }

        .reaction-button::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left var(--transition-slow);
        }

        .reaction-button:hover::after {
            left: 100%;
        }

        .reaction-button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        .reaction-button.active-like {
            background: linear-gradient(45deg, var(--success-color), #66bb6a);
            border-color: var(--success-color);
            color: white;
            box-shadow: 0 0 15px rgba(76, 175, 80, 0.3);
        }

        .reaction-button.active-dislike {
            background: linear-gradient(45deg, var(--error-color), #ef5350);
            border-color: var(--error-color);
            color: white;
            box-shadow: 0 0 15px rgba(244, 67, 54, 0.3);
        }

        .reaction-button .count {
            margin-left: 5px;
            font-weight: bold;
            padding: 2px 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
        }

        /* Section de notation améliorée */
        .rating-section {
            margin-top: 25px;
            background: linear-gradient(135deg, var(--tertiary-bg) 0%, var(--card-bg) 100%);
            padding: 25px;
            border-radius: var(--border-radius);
            text-align: center;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-light);
        }

        .rating-section h3 {
            color: var(--text-primary);
            margin-bottom: 20px;
            font-size: 1.3em;
            font-weight: 600;
        }

        .stars {
            font-size: 2.2em;
            margin-bottom: 15px;
            display: flex;
            justify-content: center;
            gap: 8px;
        }

        .rating-star {
            cursor: pointer;
            transition: all var(--transition-fast);
            color: var(--border-color);
            filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.3));
        }

        .rating-star:hover {
            color: #FFD700;
            transform: scale(1.2) rotate(5deg);
            filter: drop-shadow(0 0 10px rgba(255, 215, 0, 0.5));
        }

        .rating-star.fas,
        .rating-star.hovered {
            color: #FFD700;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }

        .rating-star[disabled] {
            cursor: not-allowed;
            opacity: 0.6;
        }

        .average-rating-display {
            font-size: 1.2em;
            color: var(--text-secondary);
            font-weight: 500;
        }

        #average-rating {
            font-weight: bold;
            color: var(--primary-red);
            font-size: 1.1em;
        }

        /* Section commentaires améliorée */
        .comment-section {
            background: linear-gradient(135deg, var(--tertiary-bg) 0%, var(--card-bg) 100%);
            padding: 30px;
            border-radius: var(--border-radius);
            margin-top: 30px;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-medium);
        }

        .comment-section h2 {
            color: var(--primary-red);
            margin-bottom: 25px;
            text-align: center;
            font-size: 1.8em;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .comment-form {
            margin-bottom: 30px;
        }

        .comment-form textarea {
            width: 100%;
            padding: 15px;
            margin-bottom: 15px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            background: var(--card-bg);
            color: var(--text-primary);
            min-height: 100px;
            resize: vertical;
            transition: all var(--transition-medium);
            font-family: inherit;
            font-size: 1em;
        }

        .comment-form textarea:focus {
            outline: none;
            border-color: var(--primary-red);
            box-shadow: 0 0 15px rgba(229, 9, 20, 0.2);
            transform: translateY(-2px);
        }

        .comment-form button {
            background: linear-gradient(45deg, var(--primary-red), var(--primary-red-hover));
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all var(--transition-medium);
            font-weight: 600;
            font-size: 1em;
            box-shadow: var(--shadow-light);
        }

        .comment-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(229, 9, 20, 0.4);
        }

        /* Éléments de commentaire améliorés */
        .comment-item {
            background: linear-gradient(135deg, var(--card-bg) 0%, rgba(51, 51, 51, 0.8) 100%);
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .comment-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--primary-red), var(--primary-red-hover));
            opacity: 0;
            transition: opacity var(--transition-medium);
        }

        .comment-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-medium);
            border-color: var(--primary-red);
        }

        .comment-item:hover::before {
            opacity: 1;
        }

        .comment-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .comment-author-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .comment-author-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-red);
            box-shadow: var(--shadow-light);
            transition: transform var(--transition-medium);
        }

        .comment-author-info img:hover {
            transform: scale(1.1);
        }

        .comment-author {
            color: var(--primary-red);
            font-weight: bold;
            font-size: 1.1em;
        }

        .comment-date {
            color: var(--text-muted);
            font-size: 0.9em;
        }

        .comment-actions {
            display: flex;
            gap: 8px;
        }

        .comment-actions button {
            background: var(--border-color);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: var(--border-radius-small);
            cursor: pointer;
            font-size: 0.85em;
            transition: all var(--transition-fast);
        }

        .comment-actions button:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-light);
        }

        .edit-comment-button {
            background: #007bff !important;
        }

        .edit-comment-button:hover {
            background: #0056b3 !important;
        }

        .delete-comment-button {
            background: var(--error-color) !important;
        }

        .delete-comment-button:hover {
            background: #bd2130 !important;
        }

        .comment-text {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-top: 10px;
        }

        /* Réactions aux commentaires */
        .comment-reactions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .comment-reaction-button {
            background: var(--border-color);
            color: var(--text-primary);
            border: none;
            padding: 8px 12px;
            border-radius: var(--border-radius-small);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all var(--transition-medium);
            font-size: 0.9em;
        }

        .comment-reaction-button:hover {
            background: var(--card-bg);
            transform: translateY(-1px);
        }

        .comment-reaction-button.active-like {
            background: var(--success-color);
            color: white;
        }

        .comment-reaction-button.active-dislike {
            background: var(--error-color);
            color: white;
        }

        /* Sidebars améliorées */
        .series-sidebar,
        .related-videos-sidebar {
            flex: 1;
            min-width: 300px;
            background: linear-gradient(135deg, var(--tertiary-bg) 0%, var(--card-bg) 100%);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-medium);
            border: 1px solid var(--border-color);
            max-height: calc(100vh - 120px);
            overflow-y: auto;
            transition: transform var(--transition-medium);
        }

        .series-sidebar:hover,
        .related-videos-sidebar:hover {
            transform: translateY(-2px);
        }

        .series-sidebar h2,
        .related-videos-sidebar h2 {
            color: var(--primary-red);
            font-size: 1.5em;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
        }

        /* Épisodes de série */
        .episode-list {
            list-style: none;
        }

        .episode-item {
            margin-bottom: 12px;
            border-radius: var(--border-radius);
            overflow: hidden;
            transition: all var(--transition-medium);
            border: 1px solid transparent;
        }

        .episode-item:hover {
            transform: translateX(5px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-light);
        }

        .episode-item a {
            display: flex;
            padding: 12px;
            text-decoration: none;
            color: var(--text-primary);
            background: var(--card-bg);
            transition: background var(--transition-medium);
        }

        .episode-item:hover a {
            background: rgba(229, 9, 20, 0.1);
        }

        .episode-item.current-episode {
            border-color: var(--primary-red);
            box-shadow: 0 0 15px rgba(229, 9, 20, 0.3);
        }

        .episode-item.current-episode a {
            background: linear-gradient(45deg, var(--primary-red), var(--primary-red-hover));
            color: white;
        }

        .episode-thumbnail {
            width: 80px;
            height: 45px;
            object-fit: cover;
            border-radius: var(--border-radius-small);
            margin-right: 12px;
            box-shadow: var(--shadow-light);
        }

        .episode-title {
            font-weight: 600;
            line-height: 1.3;
        }

        /* Vidéos similaires */
        .related-video-item {
            display: flex;
            margin-bottom: 15px;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            transition: all var(--transition-medium);
            border: 1px solid transparent;
        }

        .related-video-item:hover {
            background: rgba(229, 9, 20, 0.1);
            transform: translateY(-2px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-medium);
        }

        .related-video-item img {
            width: 120px;
            height: 70px;
            object-fit: cover;
            transition: transform var(--transition-medium);
        }

        .related-video-item:hover img {
            transform: scale(1.05);
        }

        .related-video-info {
            flex-grow: 1;
            padding: 12px;
        }

        .related-video-info h3 {
            font-size: 1em;
            margin: 0 0 8px 0;
            color: var(--text-primary);
            line-height: 1.3;
            font-weight: 600;
        }

        .related-video-info p {
            font-size: 0.85em;
            color: var(--text-muted);
            margin: 0;
        }

        /* Messages d'erreur et de succès */
        .error-message {
            color: var(--error-color);
            background: rgba(244, 67, 54, 0.1);
            padding: 12px 20px;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--error-color);
            margin: 15px 0;
            text-align: center;
            font-weight: 500;
        }

        .success-message {
            color: var(--success-color);
            background: rgba(76, 175, 80, 0.1);
            padding: 12px 20px;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--success-color);
            margin: 15px 0;
            text-align: center;
            font-weight: 500;
        }

        /* Responsive amélioré */
        @media (max-width: 1200px) {
            .video-container {
                flex-direction: column;
                padding: 20px;
                gap: 20px;
            }

            .video-player-wrapper,
            .series-sidebar,
            .related-videos-sidebar {
                min-width: unset;
                width: 100%;
                flex: none;
            }

            .series-sidebar,
            .related-videos-sidebar {
                max-height: 400px;
            }
        }

        @media (max-width: 768px) {
            .video-container {
                padding: 15px;
            }

            .video-details {
                padding: 20px;
            }

            .video-details h1 {
                font-size: 1.8em;
            }

            .video-actions {
                flex-direction: column;
                gap: 10px;
            }

            .action-button,
            .reaction-button {
                justify-content: center;
            }

            .video-navigation-buttons {
                flex-direction: column;
                gap: 10px;
            }

            .stars {
                font-size: 1.8em;
                gap: 5px;
            }
        }

        /* Scrollbar personnalisée */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--secondary-bg);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-red);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-red-hover);
        }

        /* Footer */
        footer {
            background: var(--dark-bg);
            color: var(--text-muted);
            text-align: center;
            padding: 20px;
            margin-top: 50px;
            border-top: 1px solid var(--border-color);
        }
    </style>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete1.php' ; ?>
<br><br><br><br>
<main class="video-container">
        <?php if ($video): ?>
            <div class="video-player-wrapper">
                <video id="videoPlayer" controls autoplay>
                    <source src="uploads/videos/<?php echo htmlspecialchars($video['filename']); ?>" type="video/mp4">
                    Votre navigateur ne supporte pas la balise vidéo.
                </video>
                
                <div class="video-navigation-buttons">
                    <?php if ($prev_video_id): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($prev_video_id); ?>" class="nav-button">
                            <i class="fas fa-backward"></i> Précédent
                        </a>
                    <?php else: ?>
                        <button class="nav-button disabled" disabled><i class="fas fa-backward"></i> Précédent</button>
                    <?php endif; ?>

                    <?php if ($next_video_id): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($next_video_id); ?>" class="nav-button">
                            Suivant <i class="fas fa-forward"></i>
                        </a>
                    <?php else: ?>
                        <button class="nav-button disabled" disabled>Suivant <i class="fas fa-forward"></i></button>
                    <?php endif; ?>
                </div>

                <div class="video-details">
                    <h1><?php echo htmlspecialchars($video['title']); ?></h1>

                    <?php if ($series_info): ?>
                        <p class="series-tag">Série : <?php echo htmlspecialchars($series_info['name']); ?></p>
                    <?php endif; ?>

                    <div class="video-meta">
                        <span><i class="fas fa-eye"></i> <?php echo format_views($video['views']); ?> vues</span>
                        <span><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars(date("d/m/Y", strtotime($video['uploaded_at']))); ?></span>
                    </div>

                    <div class="video-description">
                        <?php echo nl2br(htmlspecialchars($video['description'])); ?>
                    </div>

                    <div class="video-actions">
                        <button type="button" id="favorite-button"
                                class="action-button favorite-button <?php echo $is_favorite ? 'active' : ''; ?>"
                                data-video-id="<?php echo $video_id; ?>"
                                data-is-favorite="<?php echo $is_favorite ? 'true' : 'false'; ?>"
                                <?php echo $loggedIn ? '' : 'disabled title="Connectez-vous pour ajouter aux favoris"'; ?>>
                            <i id="favorite-icon" class="fa-star <?php echo $is_favorite ? 'fas' : 'far'; ?>"></i>
                            <span id="favorite-text"><?php echo $is_favorite ? 'Retirer des Favoris' : 'Ajouter aux Favoris'; ?></span>
                        </button>

                        <button type="button" class="reaction-button <?php echo ($user_reaction === 'like') ? 'active-like' : ''; ?>"
                                data-reaction-type="like"
                                <?php echo $loggedIn ? '' : 'disabled title="Connectez-vous pour réagir"'; ?>>
                            <i class="fas fa-thumbs-up"></i> <span class="count" id="likes-count"><?php echo $likes_count; ?></span>
                        </button>

                        <button type="button" class="reaction-button <?php echo ($user_reaction === 'dislike') ? 'active-dislike' : ''; ?>"
                                data-reaction-type="dislike"
                                <?php echo $loggedIn ? '' : 'disabled title="Connectez-vous pour réagir"'; ?>>
                            <i class="fas fa-thumbs-down"></i> <span class="count" id="dislikes-count"><?php echo $dislikes_count; ?></span>
                        </button>
                    </div>

                    <div class="rating-section">
                        <h3>Notez cette vidéo</h3>
                        <div class="stars" data-user-rating="<?php echo $user_rating; ?>" data-logged-in="<?php echo $loggedIn ? 'true' : 'false'; ?>">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="far fa-star rating-star" data-rating="<?php echo $i; ?>"
                                   title="<?php echo $loggedIn ? 'Cliquez pour noter ' . $i . ' étoile(s)' : 'Connectez-vous pour noter'; ?>"
                                   <?php echo $loggedIn ? '' : 'disabled'; ?>></i>
                            <?php endfor; ?>
                        </div>
                        <p class="average-rating-display">
                            Note moyenne: <span id="average-rating"><?php echo $average_rating; ?></span>/5 
                            (<span id="rating-count"><?php echo $rating_count; ?></span> votes)
                        </p>
                        <?php if (!$loggedIn): ?>
                            <p style="font-size: 0.9em; color: var(--text-muted); margin-top: 10px;">
                                Connectez-vous pour noter cette vidéo.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="comment-section">
                    <h2><i class="fas fa-comments"></i> Commentaires</h2>
                    <div id="comment-messages">
                        <?php if ($comment_err): ?>
                            <p class="error-message"><?php echo $comment_err; ?></p>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['comment_message'])): 
                            if (strpos($_SESSION['comment_message'], 'Erreur') === 0) {
                                echo '<p class="error-message">' . $_SESSION['comment_message'] . '</p>';
                            } else {
                                echo '<p class="success-message">' . $_SESSION['comment_message'] . '</p>';
                            }
                            unset($_SESSION['comment_message']);
                        endif; ?>
                    </div>

                    <?php if ($loggedIn): ?>
                        <form id="comment-form" class="comment-form">
                            <textarea name="comment_text" id="comment_text_area" 
                                      placeholder="Partagez votre avis sur cette vidéo..." 
                                      rows="4" required></textarea>
                            <button type="submit">
                                <i class="fas fa-paper-plane"></i> Poster le commentaire
                            </button>
                        </form>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--text-muted); padding: 20px; background: rgba(255,255,255,0.05); border-radius: var(--border-radius);">
                            <i class="fas fa-sign-in-alt"></i> Connectez-vous pour laisser un commentaire.
                        </p>
                    <?php endif; ?>

                    <div class="comment-list" id="comment-list">
                        <?php if (!empty($comments)): ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment-item" data-comment-id="<?php echo htmlspecialchars($comment["comment_id"]); ?>">
                                    <div class="comment-header">
                                        <div class="comment-author-info">
                                            <?php
                                                $profilePicPath = !empty($comment["profile_picture"]) && file_exists('uploads/' . $comment["profile_picture"]) ?
                                                                  'uploads/' . htmlspecialchars($comment["profile_picture"]) :
                                                                  'uploads/default.jpg';
                                            ?>
                                            <img src="<?php echo $profilePicPath; ?>" alt="Photo de profil de <?php echo htmlspecialchars($comment["username"]); ?>">
                                            <div>
                                                <div class="comment-author"><?php echo htmlspecialchars($comment["username"]); ?></div>
                                                <div class="comment-date"><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($comment["created_at"]))); ?></div>
                                            </div>
                                        </div>
                                        <?php if ($loggedIn && $user_id == $comment["user_comment_id"]): ?>
                                            <div class="comment-actions">
                                                <button class="edit-comment-button" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="delete-comment-button" title="Supprimer">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <p class="comment-text-display"><?php echo nl2br(htmlspecialchars($comment["comment_text"])); ?></p>


                                    <div class="comment-reactions">
                                        <button type="button" class="comment-reaction-button" 
                                                data-comment-id="<?php echo htmlspecialchars($comment["comment_id"]); ?>" 
                                                data-reaction-type="like"
                                                <?php echo $loggedIn ? '' : 'disabled'; ?>>
                                            <i class="fas fa-thumbs-up"></i>
                                            <span class="count" id="comment-likes-<?php echo htmlspecialchars($comment["comment_id"]); ?>">
                                                <?php echo getCommentReactionCount($conn, $comment["comment_id"], 'like'); ?>
                                            </span>
                                        </button>
                                        <button type="button" class="comment-reaction-button" 
                                                data-comment-id="<?php echo htmlspecialchars($comment["comment_id"]); ?>" 
                                                data-reaction-type="dislike"
                                                <?php echo $loggedIn ? '' : 'disabled'; ?>>
                                            <i class="fas fa-thumbs-down"></i>
                                            <span class="count" id="comment-dislikes-<?php echo htmlspecialchars($comment["comment_id"]); ?>">
                                                <?php echo getCommentReactionCount($conn, $comment["comment_id"], 'dislike'); ?>
                                            </span>
                                        </button>
                                    </div>
                                    
                                    
                                    <div class="edit-comment-form" style="display: none;">
                                        <textarea class="edit-comment-textarea"><?php echo htmlspecialchars($comment["comment_text"]); ?></textarea>
                                        <button class="save-edit-button">
                                            <i class="fas fa-save"></i> Sauvegarder
                                        </button>
                                        <button class="cancel-edit-button">
                                            <i class="fas fa-times"></i> Annuler
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p id="no-comments-message" style="text-align: center; color: var(--text-muted); padding: 30px; background: rgba(255,255,255,0.05); border-radius: var(--border-radius);">
                                <i class="fas fa-comment-slash"></i><br>
                                Soyez le premier à commenter cette vidéo !
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($series_info && count($videos_in_series) > 1): ?>
                <div class="series-sidebar">
                    <h2><i class="fas fa-list"></i> <?php echo htmlspecialchars($series_info['name']); ?></h2>
                    <ul class="episode-list">
                        <?php foreach ($videos_in_series as $episode): ?>
                            <li class="episode-item <?php echo ($episode['id'] == $video_id) ? 'current-episode' : ''; ?>">
                                <a href="watch.php?id=<?php echo htmlspecialchars($episode['id']); ?>">
                                    <img src="uploads/thumbnails/<?php echo htmlspecialchars($episode['thumbnail']); ?>" 
                                         alt="Miniature <?php echo htmlspecialchars($episode['title']); ?>" 
                                         class="episode-thumbnail">
                                    <div class="episode-details">
                                        <div class="episode-title"><?php echo htmlspecialchars($episode['title']); ?></div>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <aside class="related-videos-sidebar">
                <h2><i class="fas fa-video"></i> Vidéos similaires</h2>
                <?php if (!empty($related_videos)): ?>
                    <?php foreach ($related_videos as $related_video): ?>
                        <a href="watch.php?id=<?php echo htmlspecialchars($related_video['id']); ?>" class="related-video-item">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($related_video['thumbnail']); ?>" 
                                 alt="Miniature de <?php echo htmlspecialchars($related_video['title']); ?>">
                            <div class="related-video-info">
                                <h3><?php echo htmlspecialchars($related_video['title']); ?></h3>
                                <p><i class="fas fa-eye"></i> <?php echo format_views($related_video['views']); ?> vues</p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-related-videos-message" style="text-align: center; color: var(--text-muted); padding: 20px;">
                        <i class="fas fa-search"></i><br>
                        Aucune vidéo similaire trouvée.
                    </p>
                <?php endif; ?>
            </aside>

        <?php else: ?>
            <div style="text-align: center; padding: 50px; background: var(--tertiary-bg); border-radius: var(--border-radius); margin: 50px auto; max-width: 600px;">
                <i class="fas fa-exclamation-triangle" style="font-size: 3em; color: var(--warning-color); margin-bottom: 20px;"></i>
                <h2 style="color: var(--text-primary); margin-bottom: 15px;">Vidéo introuvable</h2>
                <p class="error-message">Désolé, la vidéo que vous recherchez n'a pas été trouvée.</p>
                <a href="index.php" style="display: inline-block; margin-top: 20px; padding: 12px 25px; background: var(--primary-red); color: white; text-decoration: none; border-radius: var(--border-radius); transition: all var(--transition-medium);">
                    <i class="fas fa-home"></i> Retour à l'accueil
                </a>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php' ; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const videoId = <?php echo json_encode($video_id); ?>;
            const loggedIn = <?php echo json_encode($loggedIn); ?>;
            const currentUserId = <?php echo json_encode($user_id); ?>; 
            const currentUsername = <?php echo json_encode($username); ?>;
            // Assuming default profile picture path if not set
            const currentUserProfilePic = 'uploads/default.jpg'; // You might need to retrieve the actual user's profile picture if available in PHP session.
            
            // Données PHP passées au JavaScript
            const videosInSeries = <?php echo json_encode($videos_in_series); ?>;
            const relatedVideos = <?php echo json_encode($related_videos); ?>; // Toutes les vidéos liées, même vues
            const watchedVideoIds = <?php echo json_encode($watched_video_ids); ?>; // IDs des vidéos déjà vues par l'utilisateur

            // Référence à l'élément vidéo
            const videoPlayer = document.getElementById('videoPlayer');


            // --- Logique AJAX pour les réactions (déjà existante) ---
            const likeButton = document.querySelector('[data-reaction-type="like"]');
            const dislikeButton = document.querySelector('[data-reaction-type="dislike"]');
            const likesCountSpan = document.getElementById('likes-count');
            const dislikesCountSpan = document.getElementById('dislikes-count');

            // --- NOUVELLE LOGIQUE AJAX pour les réactions aux commentaires ---
function sendCommentReaction(commentId, reactionType, buttonElement) {
    const formData = new FormData();
    formData.append('comment_id', commentId);
    formData.append('reaction_type', reactionType);

    fetch('handle_comment_reaction.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok ' + response.statusText);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            const likesCountSpan = document.getElementById(`comment-likes-${commentId}`);
            const dislikesCountSpan = document.getElementById(`comment-dislikes-${commentId}`);
            
            likesCountSpan.textContent = data.likes;
            dislikesCountSpan.textContent = data.dislikes;

            // Retirer les classes actives de tous les boutons de réaction du commentaire
            const commentReactionsDiv = buttonElement.closest('.comment-reactions');
            commentReactionsDiv.querySelectorAll('.comment-reaction-button').forEach(btn => {
                btn.classList.remove('active-like', 'active-dislike');
            });
            
            // Ajouter la classe active au bouton cliqué si une réaction a été enregistrée
            if (data.user_reaction === 'like') {
                commentReactionsDiv.querySelector('[data-reaction-type="like"]').classList.add('active-like');
            } else if (data.user_reaction === 'dislike') {
                commentReactionsDiv.querySelector('[data-reaction-type="dislike"]').classList.add('active-dislike');
            }
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Erreur AJAX réaction commentaire:', error);
        alert('Une erreur de communication est survenue lors de la réaction.');
    });
}

// Ajouter des écouteurs d'événements aux boutons de réaction aux commentaires
document.querySelectorAll('.comment-reaction-button').forEach(button => {
    button.addEventListener('click', function() {
        if (!loggedIn) {
            alert("Veuillez vous connecter pour réagir à un commentaire.");
            return;
        }
        const commentId = this.dataset.commentId;
        const reactionType = this.dataset.reactionType;
        
        // Déterminer la nouvelle action
        let newReactionType = reactionType;
        if (this.classList.contains('active-' + reactionType)) {
            newReactionType = 'none'; // L'utilisateur annule sa réaction
        }

        sendCommentReaction(commentId, newReactionType, this);
    });
});

            if (loggedIn) { // S'assurer que l'utilisateur est connecté pour les actions AJAX
                function sendReaction(reactionType) {
                    const formData = new FormData();
                    formData.append('video_id', videoId);
                    formData.append('reaction_type', reactionType);

                    fetch('handle_reaction.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok ' + response.statusText);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            likesCountSpan.textContent = data.likes;
                            dislikesCountSpan.textContent = data.dislikes;

                            likeButton.classList.remove('active-like');
                            dislikeButton.classList.remove('active-dislike');

                            if (data.user_reaction === 'like') {
                                likeButton.classList.add('active-like');
                            } else if (data.user_reaction === 'dislike') {
                                dislikeButton.classList.add('active-dislike');
                            }
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Erreur AJAX réaction:', error);
                        alert('Une erreur de communication est survenue lors de la réaction. Vérifiez la console pour les détails.');
                    });
                }

                if (likeButton) {
                    likeButton.addEventListener('click', function() {
                        const currentReaction = this.classList.contains('active-like') ? 'none' : 'like';
                        sendReaction(currentReaction);
                    });
                }

                if (dislikeButton) {
                    dislikeButton.addEventListener('click', function() {
                        const currentReaction = this.classList.contains('active-dislike') ? 'none' : 'dislike';
                        sendReaction(currentReaction);
                    });
                }


                // --- NOUVELLE LOGIQUE AJAX pour les FAVORIS ---
                const favoriteButton = document.getElementById('favorite-button');
                const favoriteIcon = document.getElementById('favorite-icon');
                const favoriteText = document.getElementById('favorite-text');

                if (favoriteButton) {
                    favoriteButton.addEventListener('click', function() {
                        const currentIsFavorite = this.dataset.isFavorite === 'true'; // Récupère l'état actuel
                        const action = currentIsFavorite ? 'remove' : 'add'; // Détermine l'action

                        const formData = new FormData();
                        formData.append('video_id', videoId);
                        formData.append('action', action); // 'add' ou 'remove'

                        fetch('handle_favorite.php', { // Cible le nouveau script AJAX
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok ' + response.statusText);
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                // Mettre à jour l'état du bouton et du texte
                                if (data.is_favorite) {
                                    favoriteButton.classList.add('active');
                                    favoriteIcon.classList.remove('far');
                                    favoriteIcon.classList.add('fas');
                                    favoriteText.textContent = 'Retirer des Favoris';
                                    favoriteButton.dataset.isFavorite = 'true'; // Mettre à jour le dataset
                                } else {
                                    favoriteButton.classList.remove('active');
                                    favoriteIcon.classList.remove('fas');
                                    favoriteIcon.classList.add('far');
                                    favoriteText.textContent = 'Ajouter aux Favoris';
                                    favoriteButton.dataset.isFavorite = 'false'; // Mettre à jour le dataset
                                }
                                // Optionnel: Afficher un petit message de succès temporaire
                                // alert(data.message);
                            } else {
                                alert('Erreur favori: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Erreur AJAX favori:', error);
                            alert('Une erreur de communication est survenue lors de l\'action de favori. Vérifiez la console pour les détails.');
                        });
                    });
                }
            } // Fin du if(loggedIn) pour les actions AJAX


            // --- NOUVELLE LOGIQUE AJAX pour l'ajout de commentaires (AJAX) ---
            const commentForm = document.getElementById('comment-form');
            const commentTextArea = document.getElementById('comment_text_area');
            const commentList = document.getElementById('comment-list');
            const commentMessagesDiv = document.getElementById('comment-messages');
            const noCommentsMessage = document.getElementById('no-comments-message'); // Get the "no comments" message element

            if (commentForm) {
                commentForm.addEventListener('submit', function(event) {
                    event.preventDefault(); // Empêcher le rechargement de la page

                    const commentText = commentTextArea.value.trim();

                    if (commentText === '') {
                        displayCommentMessage('Veuillez entrer votre commentaire.', 'error');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('video_id', videoId);
                    formData.append('comment_text', commentText);

                    fetch('handle_comment_post.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok ' + response.statusText);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Supprimer le message "Soyez le premier à commenter" si présent
                            if (noCommentsMessage) {
                                noCommentsMessage.remove();
                            }

                            // Construire le nouvel élément de commentaire
                            const newCommentItem = document.createElement('div');
                            newCommentItem.classList.add('comment-item');
                            newCommentItem.dataset.commentId = data.comment.comment_id;
                            newCommentItem.innerHTML = `
                                <div class="comment-header">
                                    <div class="comment-author-info">
                                        <img src="${data.comment.profile_picture}" alt="Photo de profil de ${data.comment.username}">
                                        <span class="comment-author">${data.comment.username}</span>
                                        <span class="comment-date">${data.comment.created_at}</span>
                                    </div>
                                    <div class="comment-actions">
                                        <button class="edit-comment-button">Modifier</button>
                                        <button class="delete-comment-button">Supprimer</button>
                                    </div>
                                </div>
                                <p class="comment-text-display">${data.comment.comment_text.replace(/\n/g, '<br>')}</p>
                                <div class="edit-comment-form" style="display: none;">
                                    <textarea class="edit-comment-textarea">${data.comment.comment_text}</textarea>
                                    <button class="save-edit-button">Sauvegarder</button>
                                    <button class="cancel-edit-button">Annuler</button>
                                </div>
                            `;
                            
                            // Insérer le nouveau commentaire en haut de la liste
                            commentList.prepend(newCommentItem);

                            // Vider le champ de commentaire
                            commentTextArea.value = '';
                            displayCommentMessage('Commentaire posté avec succès.', 'success');

                            // Attacher les écouteurs d'événements pour les nouveaux boutons Modifier/Supprimer
                            attachCommentActionListeners(newCommentItem);

                        } else {
                            displayCommentMessage('Erreur lors de l\'envoi du commentaire: ' + data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Erreur AJAX post commentaire:', error);
                        displayCommentMessage('Une erreur de communication est survenue lors de l\'envoi du commentaire.', 'error');
                    });
                });
            }

            function displayCommentMessage(message, type) {
                commentMessagesDiv.innerHTML = `<p class="${type}-message">${message}</p>`;
                setTimeout(() => {
                    commentMessagesDiv.innerHTML = '';
                }, 5000); // Masquer le message après 5 secondes
            }


            // --- Logique pour l'édition et la suppression des commentaires (factorisée) ---
            function attachCommentActionListeners(commentElement) {
                const editButton = commentElement.querySelector('.edit-comment-button');
                const deleteButton = commentElement.querySelector('.delete-comment-button');
                const cancelButton = commentElement.querySelector('.cancel-edit-button');
                const saveButton = commentElement.querySelector('.save-edit-button');

                if (editButton) {
                    editButton.addEventListener('click', function() {
                        const commentItem = this.closest('.comment-item');
                        const displayArea = commentItem.querySelector('.comment-text-display');
                        const editForm = commentItem.querySelector('.edit-comment-form');
                        const textarea = commentItem.querySelector('.edit-comment-textarea');

                        displayArea.style.display = 'none';
                        editForm.style.display = 'block';
                        textarea.focus();
                    });
                }

                if (cancelButton) {
                    cancelButton.addEventListener('click', function() {
                        const commentItem = this.closest('.comment-item');
                        const displayArea = commentItem.querySelector('.comment-text-display');
                        const editForm = commentItem.querySelector('.edit-comment-form');

                        editForm.style.display = 'none';
                        displayArea.style.display = 'block';
                    });
                }

                if (saveButton) {
                    saveButton.addEventListener('click', function() {
                        const commentItem = this.closest('.comment-item');
                        const commentId = commentItem.dataset.commentId;
                        const newCommentText = commentItem.querySelector('.edit-comment-textarea').value;

                        if (newCommentText.trim() === '') {
                            alert('Le commentaire ne peut pas être vide.');
                            return;
                        }

                        const formData = new FormData();
                        formData.append('comment_id', commentId);
                        formData.append('comment_text', newCommentText);

                        fetch('handle_comment_edit.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok ' + response.statusText);
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                const displayArea = commentItem.querySelector('.comment-text-display');
                                const editForm = commentItem.querySelector('.edit-comment-form');

                                displayArea.innerHTML = data.new_text.replace(/\n/g, '<br>'); // Mettre à jour avec le nouveau texte
                                editForm.style.display = 'none';
                                displayArea.style.display = 'block';
                                displayCommentMessage(data.message, 'success');
                            } else {
                                displayCommentMessage('Erreur: ' + data.message, 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Erreur AJAX édition:', error);
                            displayCommentMessage('Une erreur de communication est survenue lors de la modification du commentaire.', 'error');
                        });
                    });
                }

                if (deleteButton) {
                    deleteButton.addEventListener('click', function() {
                        const commentItem = this.closest('.comment-item');
                        const commentId = commentItem.dataset.commentId;

                        if (confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?')) {
                            const formData = new FormData();
                            formData.append('comment_id', commentId);

                            fetch('handle_comment_delete.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Network response was not ok ' + response.statusText);
                                }
                                return response.json();
                            })
                            .then(data => {
                                if (data.success) {
                                    commentItem.remove(); // Supprime l'élément du DOM
                                    displayCommentMessage(data.message, 'success');
                                    // Vérifier si la liste de commentaires est vide après suppression
                                    if (commentList.children.length === 0) {
                                        const p = document.createElement('p');
                                        p.id = 'no-comments-message';
                                        p.style.cssText = 'text-align: center; color: #888;';
                                        p.textContent = 'Soyez le premier à commenter cette vidéo !';
                                        commentList.appendChild(p);
                                    }

                                } else {
                                    displayCommentMessage('Erreur: ' + data.message, 'error');
                                }
                            })
                            .catch(error => {
                                console.error('Erreur AJAX suppression:', error);
                                displayCommentMessage('Une erreur de communication est survenue lors de la suppression du commentaire.', 'error');
                            });
                        }
                    });
                }
            }

            // Attacher les écouteurs pour tous les commentaires existants au chargement
            document.querySelectorAll('.comment-item').forEach(attachCommentActionListeners);


            // NOUVEAU: Logique pour la notation par étoiles
            const starsContainer = document.querySelector('.stars');
            const ratingStars = document.querySelectorAll('.rating-star');
            const averageRatingSpan = document.getElementById('average-rating');
            const ratingCountSpan = document.getElementById('rating-count');

            let userCurrentRating = parseInt(starsContainer.dataset.userRating);
            const isLoggedInForRating = starsContainer.dataset.loggedIn === 'true';

            function updateStarsDisplay(rating) {
                ratingStars.forEach(star => {
                    const starValue = parseInt(star.dataset.rating);
                    if (starValue <= rating) {
                        star.classList.add('fas'); // Étoile pleine
                        star.classList.remove('far'); // Étoile vide
                    } else {
                        star.classList.remove('fas');
                        star.classList.add('far');
                    }
                });
            }

            // Affichage initial des étoiles en fonction de la note de l'utilisateur
            updateStarsDisplay(userCurrentRating);

            if (isLoggedInForRating) {
                ratingStars.forEach(star => {
                    star.addEventListener('click', function() {
                        const newRating = parseInt(this.dataset.rating);
                        sendRating(newRating);
                    });

                    star.addEventListener('mouseover', function() {
                        if (!this.hasAttribute('disabled')) {
                            const hoverRating = parseInt(this.dataset.rating);
                            ratingStars.forEach(s => {
                                const sValue = parseInt(s.dataset.rating);
                                if (sValue <= hoverRating) {
                                    s.classList.add('fas');
                                    s.classList.remove('far');
                                } else {
                                    s.classList.remove('fas');
                                    s.classList.add('far');
                                }
                            });
                        }
                    });

                    star.addEventListener('mouseout', function() {
                        // Restaurer l'affichage basé sur la note actuelle de l'utilisateur après le mouseout
                        updateStarsDisplay(userCurrentRating);
                    });
                });
            } else {
                // Désactiver visuellement les étoiles pour les utilisateurs non connectés
                ratingStars.forEach(star => {
                    star.style.cursor = 'not-allowed';
                    star.classList.add('disabled'); 
                });
            }

            function sendRating(rating) {
                const formData = new FormData();
                formData.append('video_id', videoId);
                formData.append('rating', rating);

                fetch('handle_rating.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok ' + response.statusText);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        userCurrentRating = rating; // Mettre à jour la note de l'utilisateur après un succès
                        updateStarsDisplay(userCurrentRating); // Mettre à jour les étoiles en fonction de la nouvelle note de l'utilisateur
                        averageRatingSpan.textContent = data.average_rating; // Mettre à jour la note moyenne
                        ratingCountSpan.textContent = data.rating_count; // Mettre à jour le nombre de votes
                    } else {
                        alert('Erreur lors de l\'enregistrement de votre note: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur AJAX rating:', error);
                    alert('Une erreur de communication est survenue lors de la notation.');
                });
            }


            // --- NOUVELLE LOGIQUE POUR L'AUTOPLAY (mise à jour pour la robustesse) ---
            if (videoPlayer) {
                videoPlayer.addEventListener('ended', function() {
                    let nextVideoIdToAutoplay = null;

                    // 1. Priorité: Prochain épisode non vu dans la série (si applicable)
                    if (videosInSeries && videosInSeries.length > 0) {
                        const currentVideoIndex = videosInSeries.findIndex(v => v.id === videoId);
                        if (currentVideoIndex !== -1) {
                            for (let i = currentVideoIndex + 1; i < videosInSeries.length; i++) {
                                if (!watchedVideoIds.includes(videosInSeries[i].id)) {
                                    nextVideoIdToAutoplay = videosInSeries[i].id;
                                    console.log('Autoplay: Prochain épisode non vu dans la série:', nextVideoIdToAutoplay);
                                    break;
                                }
                            }
                            // Si toutes les vidéos suivantes sont vues dans la série, et il y a encore des épisodes après
                            if (!nextVideoIdToAutoplay && (currentVideoIndex + 1) < videosInSeries.length) {
                                nextVideoIdToAutoplay = videosInSeries[currentVideoIndex + 1].id; // Fallback: prochain épisode même s'il est vu
                                console.log('Autoplay: Prochain épisode (vu) dans la série:', nextVideoIdToAutoplay);
                            }
                        }
                    }

                    // 2. Si pas de prochaine vidéo de série ou série terminée, chercher une vidéo similaire non vue
                    if (!nextVideoIdToAutoplay && relatedVideos && relatedVideos.length > 0) {
                        const unwatchedRelated = relatedVideos.filter(v => !watchedVideoIds.includes(v.id));
                        if (unwatchedRelated.length > 0) {
                            nextVideoIdToAutoplay = unwatchedRelated[0].id;
                            console.log('Autoplay: Première vidéo similaire non vue:', nextVideoIdToAutoplay);
                        } else if (relatedVideos.length > 0) {
                            // Fallback: Si toutes les vidéos similaires sont vues, prendre la première disponible
                            nextVideoIdToAutoplay = relatedVideos[0].id;
                            console.log('Autoplay: Toutes les vidéos similaires sont vues, prend la première:', nextVideoIdToAutoplay);
                        }
                    }

                    // 3. Rediriger si une prochaine vidéo est trouvée pour l'autoplay
                    if (nextVideoIdToAutoplay) {
                        window.location.href = 'watch.php?id=' + nextVideoIdToAutoplay;
                    } else {
                        console.log('Autoplay: Aucune vidéo suivante trouvée pour l\'autoplay.');
                        // Optionnel: Afficher un message à l'utilisateur ou recharger la page
                    }
                });
            }

        });
    </script>
</body>
</html>