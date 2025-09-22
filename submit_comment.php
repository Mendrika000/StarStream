<?php
// submit_comment.php
session_start();
require_once 'config.php'; // Assurez-vous que config.php est bien configuré pour la connexion à la BD

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'commentsHtml' => ''];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Vous devez être connecté pour laisser un commentaire.";
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["id"];
    $user_role = $_SESSION["role"]; // Récupère le rôle de l'utilisateur
    $video_id = isset($_POST["video_id"]) ? intval($_POST["video_id"]) : 0;
    $comment_text = isset($_POST["comment_text"]) ? trim($_POST["comment_text"]) : "";

    if ($video_id <= 0 || empty($comment_text)) {
        $response['message'] = "Commentaire vide ou vidéo non spécifiée.";
        echo json_encode($response);
        exit;
    }

    if ($conn instanceof mysqli) {
        // Préparer une instruction d'insertion
        $sql_insert_comment = "INSERT INTO comments (user_id, video_id, comment_text, created_at) VALUES (?, ?, ?, NOW())";

        if ($stmt_insert_comment = $conn->prepare($sql_insert_comment)) {
            $stmt_insert_comment->bind_param("iis", $user_id, $video_id, $comment_text);

            if ($stmt_insert_comment->execute()) {
                $response['success'] = true;
                $response['message'] = "Commentaire posté avec succès.";

                // Après l'insertion réussie, récupérer et renvoyer la liste des commentaires mise à jour en HTML
                $commentsHtml = '';
                $sql_get_comments = "SELECT c.id AS comment_id, c.comment_text, c.created_at, u.id AS user_comment_id, u.username, u.profile_picture
                                     FROM comments c
                                     JOIN users u ON c.user_id = u.id
                                     WHERE c.video_id = ?
                                     ORDER BY c.created_at DESC";
                if ($stmt_get_comments = $conn->prepare($sql_get_comments)) {
                    $stmt_get_comments->bind_param("i", $video_id);
                    if ($stmt_get_comments->execute()) {
                        $result_comments = $stmt_get_comments->get_result();
                        if ($result_comments->num_rows > 0) {
                            while ($comment = $result_comments->fetch_assoc()) {
                                $profile_picture = !empty($comment['profile_picture']) ? htmlspecialchars($comment['profile_picture']) : 'uploads/profile_pictures/default_profile.png';
                                $commentsHtml .= '
                                    <div class="comment-item" id="comment-' . htmlspecialchars($comment['comment_id']) . '">
                                        <img src="' . $profile_picture . '" alt="Photo de profil de ' . htmlspecialchars($comment['username']) . '" class="comment-avatar">
                                        <div class="comment-content">
                                            <div class="comment-meta">
                                                <div>
                                                    <span class="comment-author">' . htmlspecialchars($comment['username']) . '</span>
                                                    <span class="comment-date">' . date("d/m/Y H:i", strtotime($comment['created_at'])) . '</span>
                                                </div>';
                                // Condition pour afficher les boutons Modifier/Supprimer
                                if ($_SESSION["loggedin"] && ($_SESSION["id"] == $comment['user_comment_id'] || $_SESSION["role"] == 'admin')) {
                                    $commentsHtml .= '
                                                <div class="comment-actions">
                                                    <button class="edit-comment-btn" data-comment-id="' . htmlspecialchars($comment['comment_id']) . '" data-video-id="' . htmlspecialchars($video_id) . '">Modifier</button>
                                                    <button class="delete-comment-btn" data-comment-id="' . htmlspecialchars($comment['comment_id']) . '" data-video-id="' . htmlspecialchars($video_id) . '">Supprimer</button>
                                                </div>';
                                }
                                $commentsHtml .= '
                                            </div>
                                            <p class="comment-text" id="comment-text-' . htmlspecialchars($comment['comment_id']) . '">' . nl2br(htmlspecialchars($comment['comment_text'])) . '</p>
                                        </div>
                                    </div>';
                            }
                        } else {
                            $commentsHtml = '<p>Aucun commentaire pour le moment.</p>';
                        }
                    } else {
                        $response['message'] .= " Erreur lors de la récupération des commentaires mis à jour.";
                    }
                    $stmt_get_comments->close();
                } else {
                    $response['message'] .= " Erreur de préparation de la requête de récupération des commentaires.";
                }
                $response['commentsHtml'] = $commentsHtml;

            } else {
                $response['message'] = "Erreur lors de l'envoi du commentaire: " . $stmt_insert_comment->error;
            }
            $stmt_insert_comment->close();
        } else {
            $response['message'] = "Erreur de préparation de la requête de commentaire: " . $conn->error;
        }
    } else {
        $response['message'] = "Erreur de connexion à la base de données.";
    }
} else {
    $response['message'] = "Méthode de requête non valide.";
}

echo json_encode($response);
?>