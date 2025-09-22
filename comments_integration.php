<?php
// comments_integration.php
// Fichier d'intégration pour ajouter les fonctionnalités de commentaires à watch.php
// À inclure dans votre fichier watch.php existant

// --- DÉBUT : Fonctions pour les commentaires et réactions ---

/**
 * Récupère tous les commentaires d'une vidéo avec leurs réactions
 */
function getVideoComments($video_id, $user_id = null) {
    global $conn;
    
    if (!($conn instanceof mysqli) || $video_id <= 0) {
        return [];
    }
    
    // Récupérer tous les commentaires de la vidéo avec les détails
    $sql = "SELECT 
                c.id,
                c.video_id,
                c.user_id,
                c.parent_id,
                c.content,
                c.created_at,
                u.username,
                COALESCE(likes.count, 0) as likes_count,
                COALESCE(dislikes.count, 0) as dislikes_count";
    
    // Ajouter la réaction de l'utilisateur connecté si applicable
    if ($user_id) {
        $sql .= ", ur.type as user_reaction";
    }
    
    $sql .= " FROM comments c
              LEFT JOIN users u ON c.user_id = u.id
              LEFT JOIN (
                  SELECT comment_id, COUNT(*) as count 
                  FROM comment_reactions 
                  WHERE type = 'like' 
                  GROUP BY comment_id
              ) likes ON c.id = likes.comment_id
              LEFT JOIN (
                  SELECT comment_id, COUNT(*) as count 
                  FROM comment_reactions 
                  WHERE type = 'dislike' 
                  GROUP BY comment_id
              ) dislikes ON c.id = dislikes.comment_id";
    
    if ($user_id) {
        $sql .= " LEFT JOIN comment_reactions ur ON c.id = ur.comment_id AND ur.user_id = ?";
    }
    
    $sql .= " WHERE c.video_id = ?
              ORDER BY c.created_at ASC";
    
    $comments = [];
    
    if ($stmt = $conn->prepare($sql)) {
        if ($user_id) {
            $stmt->bind_param("ii", $user_id, $video_id);
        } else {
            $stmt->bind_param("i", $video_id);
        }
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $comments[] = [
                    'id' => $row['id'],
                    'video_id' => $row['video_id'],
                    'user_id' => $row['user_id'],
                    'parent_id' => $row['parent_id'],
                    'content' => htmlspecialchars($row['content']),
                    'created_at' => $row['created_at'],
                    'username' => htmlspecialchars($row['username']),
                    'likes_count' => intval($row['likes_count']),
                    'dislikes_count' => intval($row['dislikes_count']),
                    'user_reaction' => $user_id ? $row['user_reaction'] : null
                ];
            }
        }
        $stmt->close();
    }
    
    return organizeCommentsTree($comments);
}

/**
 * Organise les commentaires en arbre (parents et enfants)
 */
function organizeCommentsTree($comments) {
    $organized = [];
    $replies = [];
    
    // Séparer les commentaires principaux des réponses
    foreach ($comments as $comment) {
        if ($comment['parent_id'] === null) {
            $comment['replies'] = [];
            $organized[$comment['id']] = $comment;
        } else {
            if (!isset($replies[$comment['parent_id']])) {
                $replies[$comment['parent_id']] = [];
            }
            $replies[$comment['parent_id']][] = $comment;
        }
    }
    
    // Ajouter les réponses aux commentaires principaux
    foreach ($organized as $id => $comment) {
        if (isset($replies[$id])) {
            $organized[$id]['replies'] = $replies[$id];
        }
    }
    
    return array_values($organized);
}

/**
 * Ajoute un nouveau commentaire ou réponse
 */
function addVideoComment($video_id, $user_id, $content, $parent_id = null) {
    global $conn;
    
    if (!($conn instanceof mysqli) || $video_id <= 0 || !$user_id || empty(trim($content))) {
        return false;
    }
    
    $content = trim($content);
    
    // Validation
    if (strlen($content) > 1000) {
        return false;
    }
    
    // Vérifier que la vidéo existe
    $sql_check_video = "SELECT id FROM videos WHERE id = ?";
    if ($stmt_check = $conn->prepare($sql_check_video)) {
        $stmt_check->bind_param("i", $video_id);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows === 0) {
            $stmt_check->close();
            return false;
        }
        $stmt_check->close();
    }
    
    // Vérifier que le commentaire parent existe si spécifié
    if ($parent_id !== null) {
        $sql_check_parent = "SELECT id FROM comments WHERE id = ? AND video_id = ?";
        if ($stmt_check_parent = $conn->prepare($sql_check_parent)) {
            $stmt_check_parent->bind_param("ii", $parent_id, $video_id);
            $stmt_check_parent->execute();
            $stmt_check_parent->store_result();
            if ($stmt_check_parent->num_rows === 0) {
                $stmt_check_parent->close();
                return false;
            }
            $stmt_check_parent->close();
        }
    }
    
    // Insérer le commentaire
    $sql_insert = "INSERT INTO comments (video_id, user_id, parent_id, content) VALUES (?, ?, ?, ?)";
    if ($stmt_insert = $conn->prepare($sql_insert)) {
        $stmt_insert->bind_param("iiis", $video_id, $user_id, $parent_id, $content);
        
        if ($stmt_insert->execute()) {
            $comment_id = $conn->insert_id;
            $stmt_insert->close();
            return $comment_id;
        }
        $stmt_insert->close();
    }
    
    return false;
}

/**
 * Ajoute ou met à jour une réaction à un commentaire
 */
function addCommentReaction($comment_id, $user_id, $type) {
    global $conn;
    
    if (!($conn instanceof mysqli) || $comment_id <= 0 || !$user_id || !in_array($type, ['like', 'dislike'])) {
        return false;
    }
    
    // Vérifier que le commentaire existe
    $sql_check_comment = "SELECT id FROM comments WHERE id = ?";
    if ($stmt_check = $conn->prepare($sql_check_comment)) {
        $stmt_check->bind_param("i", $comment_id);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows === 0) {
            $stmt_check->close();
            return false;
        }
        $stmt_check->close();
    }
    
    // Vérifier si l'utilisateur a déjà réagi à ce commentaire
    $sql_check_existing = "SELECT type FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
    $existing_reaction = null;
    
    if ($stmt_existing = $conn->prepare($sql_check_existing)) {
        $stmt_existing->bind_param("ii", $user_id, $comment_id);
        $stmt_existing->execute();
        $result_existing = $stmt_existing->get_result();
        if ($result_existing->num_rows > 0) {
            $row = $result_existing->fetch_assoc();
            $existing_reaction = $row['type'];
        }
        $stmt_existing->close();
    }
    
    $conn->begin_transaction();
    
    try {
        if ($existing_reaction === null) {
            // Nouvelle réaction
            $sql_insert = "INSERT INTO comment_reactions (user_id, comment_id, type) VALUES (?, ?, ?)";
            if ($stmt_insert = $conn->prepare($sql_insert)) {
                $stmt_insert->bind_param("iis", $user_id, $comment_id, $type);
                $stmt_insert->execute();
                $stmt_insert->close();
            }
        } elseif ($existing_reaction === $type) {
            // Même réaction = supprimer (toggle)
            $sql_delete = "DELETE FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
            if ($stmt_delete = $conn->prepare($sql_delete)) {
                $stmt_delete->bind_param("ii", $user_id, $comment_id);
                $stmt_delete->execute();
                $stmt_delete->close();
            }
            $type = null; // Pour indiquer que la réaction a été supprimée
        } else {
            // Réaction différente = mettre à jour
            $sql_update = "UPDATE comment_reactions SET type = ? WHERE user_id = ? AND comment_id = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("sii", $type, $user_id, $comment_id);
                $stmt_update->execute();
                $stmt_update->close();
            }
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        return false;
    }
}

/**
 * Récupère les compteurs de réactions pour un commentaire
 */
function getCommentReactionCounts($comment_id) {
    global $conn;
    
    if (!($conn instanceof mysqli) || $comment_id <= 0) {
        return ['likes_count' => 0, 'dislikes_count' => 0];
    }
    
    $sql_count = "SELECT 
                    SUM(CASE WHEN type = 'like' THEN 1 ELSE 0 END) as likes_count,
                    SUM(CASE WHEN type = 'dislike' THEN 1 ELSE 0 END) as dislikes_count
                  FROM comment_reactions 
                  WHERE comment_id = ?";
    
    $likes_count = 0;
    $dislikes_count = 0;
    
    if ($stmt_count = $conn->prepare($sql_count)) {
        $stmt_count->bind_param("i", $comment_id);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        if ($row = $result_count->fetch_assoc()) {
            $likes_count = intval($row['likes_count'] ?? 0);
            $dislikes_count = intval($row['dislikes_count'] ?? 0);
        }
        $stmt_count->close();
    }
    
    return [
        'likes_count' => $likes_count,
        'dislikes_count' => $dislikes_count
    ];
}

// --- FIN : Fonctions pour les commentaires et réactions ---

// --- DÉBUT : Gestion des requêtes AJAX ---

// Gestion des requêtes AJAX pour les commentaires
if (isset($_GET['ajax']) && $_GET['ajax'] === 'comments') {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');

    // Gestion des requêtes OPTIONS pour CORS
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }

    // Vérifier la connexion à la base de données
    if (!($conn instanceof mysqli)) {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur de connexion à la base de données']);
        exit();
    }

    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'get':
            $video_id = isset($_GET['video_id']) ? intval($_GET['video_id']) : 0;
            if ($video_id > 0) {
                $comments = getVideoComments($video_id, $user_id);
                echo json_encode([
                    'success' => true,
                    'comments' => $comments
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID de vidéo invalide']);
            }
            break;

        case 'add':
            if (!$loggedIn) {
                http_response_code(401);
                echo json_encode(['error' => 'Vous devez être connecté pour commenter']);
                exit();
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $video_id = isset($input['video_id']) ? intval($input['video_id']) : 0;
            $parent_id = isset($input['parent_id']) ? intval($input['parent_id']) : null;
            $content = isset($input['content']) ? trim($input['content']) : '';

            if ($video_id > 0 && !empty($content)) {
                $comment_id = addVideoComment($video_id, $user_id, $content, $parent_id);
                if ($comment_id) {
                    echo json_encode([
                        'success' => true,
                        'comment_id' => $comment_id
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => 'Erreur lors de l\'ajout du commentaire']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Données invalides']);
            }
            break;

        case 'react':
            if (!$loggedIn) {
                http_response_code(401);
                echo json_encode(['error' => 'Vous devez être connecté pour réagir']);
                exit();
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $comment_id = isset($input['comment_id']) ? intval($input['comment_id']) : 0;
            $type = isset($input['type']) ? $input['type'] : '';

            if ($comment_id > 0 && in_array($type, ['like', 'dislike'])) {
                $success = addCommentReaction($comment_id, $user_id, $type);
                if ($success) {
                    $counts = getCommentReactionCounts($comment_id);
                    echo json_encode([
                        'success' => true,
                        'likes_count' => $counts['likes_count'],
                        'dislikes_count' => $counts['dislikes_count']
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => 'Erreur lors de la réaction']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Données invalides']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Action non autorisée']);
            break;
    }
    exit(); // Terminer le script après l'exécution de l'API
}

// --- FIN : Gestion des requêtes AJAX ---
?>

