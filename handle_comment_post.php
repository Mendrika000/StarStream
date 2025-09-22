<?php
session_start();
require_once 'config.php'; // Assurez-vous que votre fichier de configuration de base de données est inclus

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'comment' => null];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Vous devez être connecté pour laisser un commentaire.";
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["id"];
    $video_id = isset($_POST["video_id"]) ? intval($_POST["video_id"]) : 0;
    $comment_text = isset($_POST["comment_text"]) ? trim($_POST["comment_text"]) : "";

    if ($video_id <= 0) {
        $response['message'] = "ID de vidéo invalide.";
        echo json_encode($response);
        exit;
    }

    if (empty($comment_text)) {
        $response['message'] = "Veuillez entrer votre commentaire.";
        echo json_encode($response);
        exit;
    }

    // Préparer une instruction d'insertion
    $sql_insert_comment = "INSERT INTO comments (user_id, video_id, comment_text, created_at) VALUES (?, ?, ?, NOW())";

    if ($stmt_insert_comment = $conn->prepare($sql_insert_comment)) {
        $stmt_insert_comment->bind_param("iis", $user_id, $video_id, $comment_text);

        if ($stmt_insert_comment->execute()) {
            $last_comment_id = $conn->insert_id; // Récupère l'ID du commentaire inséré

            // Récupérer les informations du commentaire nouvellement inséré pour les renvoyer au client
            $sql_get_new_comment = "SELECT c.id AS comment_id, c.comment_text, c.created_at, u.username, u.profile_picture
                                    FROM comments c
                                    JOIN users u ON c.user_id = u.id
                                    WHERE c.id = ?";
            if ($stmt_get_new_comment = $conn->prepare($sql_get_new_comment)) {
                $stmt_get_new_comment->bind_param("i", $last_comment_id);
                $stmt_get_new_comment->execute();
                $result_new_comment = $stmt_get_new_comment->get_result();
                if ($row = $result_new_comment->fetch_assoc()) {
                    // Formatter la date pour qu'elle corresponde à celle affichée sur la page
                    $row['created_at'] = date("d/m/Y H:i", strtotime($row['created_at']));
                    // Assurez-vous que le chemin de la photo de profil est correct
                    $row['profile_picture'] = !empty($row['profile_picture']) && file_exists('uploads/' . $row['profile_picture']) ?
                                                'uploads/' . htmlspecialchars($row['profile_picture']) :
                                                'uploads/default.jpg';
                    $response['success'] = true;
                    $response['message'] = "Commentaire posté avec succès.";
                    $response['comment'] = $row;
                } else {
                    $response['message'] = "Commentaire posté, mais impossible de récupérer les détails.";
                }
                $stmt_get_new_comment->close();
            } else {
                $response['message'] = "Erreur de préparation de la requête de récupération du nouveau commentaire: " . $conn->error;
            }
        } else {
            $response['message'] = "Erreur lors de l'envoi du commentaire: " . $stmt_insert_comment->error;
        }
        $stmt_insert_comment->close();
    } else {
        $response['message'] = "Erreur de préparation de la requête de commentaire: " . $conn->error;
    }
} else {
    $response['message'] = "Requête invalide.";
}

echo json_encode($response);
$conn->close();
?>