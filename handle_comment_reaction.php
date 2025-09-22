<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php'; // Assurez-vous d'inclure votre fichier de connexion à la base de données

$response = ['success' => false, 'message' => '', 'likes' => 0, 'dislikes' => 0, 'user_reaction' => null];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Veuillez vous connecter pour réagir aux commentaires.";
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION["id"];
$comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
$reaction_type = isset($_POST['reaction_type']) ? $_POST['reaction_type'] : null;

if ($comment_id <= 0 || !in_array($reaction_type, ['like', 'dislike', 'none'])) {
    $response['message'] = "Données invalides.";
    echo json_encode($response);
    exit;
}

try {
    $conn->begin_transaction();

    // 1. Vérifier si l'utilisateur a déjà réagi à ce commentaire
    $sql_check = "SELECT type FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $user_id, $comment_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $current_reaction = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($current_reaction) {
        // L'utilisateur a déjà réagi
        if ($reaction_type === 'none' || $current_reaction['type'] === $reaction_type) {
            // L'utilisateur annule sa réaction ou clique sur le même bouton, donc on supprime
            $sql_delete = "DELETE FROM comment_reactions WHERE user_id = ? AND comment_id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("ii", $user_id, $comment_id);
            $stmt_delete->execute();
            $stmt_delete->close();
            $response['user_reaction'] = null; // Aucune réaction
        } else {
            // L'utilisateur change de réaction (like -> dislike ou inversement)
            $sql_update = "UPDATE comment_reactions SET type = ?, reacted_at = NOW() WHERE user_id = ? AND comment_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("sii", $reaction_type, $user_id, $comment_id);
            $stmt_update->execute();
            $stmt_update->close();
            $response['user_reaction'] = $reaction_type;
        }
    } elseif ($reaction_type !== 'none') {
        // L'utilisateur n'a pas réagi et en ajoute une nouvelle
        $sql_insert = "INSERT INTO comment_reactions (user_id, comment_id, type, reacted_at) VALUES (?, ?, ?, NOW())";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iis", $user_id, $comment_id, $reaction_type);
        $stmt_insert->execute();
        $stmt_insert->close();
        $response['user_reaction'] = $reaction_type;
    }

    $conn->commit();

    // 2. Récupérer les nouveaux totaux de réactions
    $sql_counts = "SELECT type, COUNT(*) as count FROM comment_reactions WHERE comment_id = ? GROUP BY type";
    $stmt_counts = $conn->prepare($sql_counts);
    $stmt_counts->bind_param("i", $comment_id);
    $stmt_counts->execute();
    $result_counts = $stmt_counts->get_result();
    while ($row = $result_counts->fetch_assoc()) {
        if ($row['type'] === 'like') {
            $response['likes'] = $row['count'];
        } elseif ($row['type'] === 'dislike') {
            $response['dislikes'] = $row['count'];
        }
    }
    $stmt_counts->close();

    $response['success'] = true;
    $response['message'] = "Réaction enregistrée avec succès.";

} catch (Exception $e) {
    $conn->rollback();
    $response['message'] = "Erreur de base de données: " . $e->getMessage();
    error_log($response['message']);
}

echo json_encode($response);
$conn->close();
?>