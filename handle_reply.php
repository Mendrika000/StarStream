<?php
// Inclure le fichier de configuration de la base de données
require_once 'config.php';
session_start();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Vous devez être connecté pour répondre à un commentaire.";
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["id"];
    $video_id = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;
    $parent_comment_id = isset($_POST['parent_comment_id']) ? intval($_POST['parent_comment_id']) : 0;
    $reply_text = isset($_POST['reply_text']) ? trim($_POST['reply_text']) : '';

    if (empty($reply_text) || $video_id == 0 || $parent_comment_id == 0) {
        $response['message'] = "Données invalides.";
        echo json_encode($response);
        exit;
    }

    $sql = "INSERT INTO comments (user_id, video_id, comment_text, parent_comment_id) VALUES (?, ?, ?, ?)";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("iisi", $user_id, $video_id, $reply_text, $parent_comment_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = "Réponse postée avec succès.";
            $response['reply'] = [
                'comment_id' => $stmt->insert_id,
                'comment_text' => $reply_text,
                'created_at' => date('d/m/Y H:i'),
                'username' => htmlspecialchars($_SESSION['username']),
                'profile_picture' => 'uploads/default.jpg' 
            ];
        } else {
            $response['message'] = "Erreur lors de l'enregistrement de la réponse: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = "Erreur de préparation de la requête: " . $conn->error;
    }
} else {
    $response['message'] = "Méthode de requête invalide.";
}

echo json_encode($response);
?>