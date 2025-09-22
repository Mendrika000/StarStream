<?php
// comment_reactions.php
// Fichier pour gérer les réactions aux commentaires via AJAX

session_start();
require_once 'config.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Utilisateur non connecté']);
    exit;
}

// Vérifier que la requête est en POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Données JSON invalides']);
    exit;
}

$action = $input['action'] ?? '';
$comment_id = intval($input['comment_id'] ?? 0);
$reaction_type = $input['reaction_type'] ?? '';
$user_id = $_SESSION["id"];

// Valider les données
if ($comment_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de commentaire invalide']);
    exit;
}

if (!in_array($reaction_type, ['like', 'dislike']) && $action !== 'remove') {
    http_response_code(400);
    echo json_encode(['error' => 'Type de réaction invalide']);
    exit;
}

try {
    if ($action === 'add' || $action === 'toggle') {
        // Vérifier si l'utilisateur a déjà réagi à ce commentaire
        $sql_check = "SELECT reaction_type FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("ii", $user_id, $comment_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            // L'utilisateur a déjà réagi
            $existing_reaction = $result_check->fetch_assoc()['reaction_type'];
            
            if ($existing_reaction === $reaction_type) {
                // Même réaction, on la supprime
                $sql_delete = "DELETE FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->bind_param("ii", $user_id, $comment_id);
                $stmt_delete->execute();
                $stmt_delete->close();
            } else {
                // Réaction différente, on la met à jour
                $sql_update = "UPDATE comment_reactions SET reaction_type = ? WHERE user_id = ? AND comment_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("sii", $reaction_type, $user_id, $comment_id);
                $stmt_update->execute();
                $stmt_update->close();
            }
        } else {
            // Nouvelle réaction
            $sql_insert = "INSERT INTO comment_reactions (user_id, comment_id, reaction_type) VALUES (?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iis", $user_id, $comment_id, $reaction_type);
            $stmt_insert->execute();
            $stmt_insert->close();
        }
        
        $stmt_check->close();
    } elseif ($action === 'remove') {
        // Supprimer la réaction
        $sql_delete = "DELETE FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("ii", $user_id, $comment_id);
        $stmt_delete->execute();
        $stmt_delete->close();
    }
    
    // Récupérer les nouveaux compteurs
    $sql_count = "SELECT reaction_type, COUNT(*) as count FROM comment_reactions WHERE comment_id = ? GROUP BY reaction_type";
    $stmt_count = $conn->prepare($sql_count);
    $stmt_count->bind_param("i", $comment_id);
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    
    $likes_count = 0;
    $dislikes_count = 0;
    
    while ($row = $result_count->fetch_assoc()) {
        if ($row['reaction_type'] === 'like') {
            $likes_count = $row['count'];
        } elseif ($row['reaction_type'] === 'dislike') {
            $dislikes_count = $row['count'];
        }
    }
    $stmt_count->close();
    
    // Vérifier la réaction actuelle de l'utilisateur
    $sql_user_reaction = "SELECT reaction_type FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
    $stmt_user_reaction = $conn->prepare($sql_user_reaction);
    $stmt_user_reaction->bind_param("ii", $user_id, $comment_id);
    $stmt_user_reaction->execute();
    $result_user_reaction = $stmt_user_reaction->get_result();
    
    $user_reaction = null;
    if ($result_user_reaction->num_rows > 0) {
        $user_reaction = $result_user_reaction->fetch_assoc()['reaction_type'];
    }
    $stmt_user_reaction->close();
    
    // Retourner la réponse JSON
    echo json_encode([
        'success' => true,
        'likes_count' => $likes_count,
        'dislikes_count' => $dislikes_count,
        'user_reaction' => $user_reaction
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>

