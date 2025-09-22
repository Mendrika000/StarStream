<?php
// handle_comment_delete.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier contient votre connexion $conn

header('Content-Type: application/json'); // Indique que la réponse est du JSON

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Vous devez être connecté pour supprimer un commentaire.";
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['comment_id'])) {
    $comment_id = intval($_POST['comment_id']);
    $user_id = $_SESSION['id']; // L'ID de l'utilisateur connecté

    // Vérifier si l'utilisateur est bien l'auteur du commentaire
    $sql_check_owner = "SELECT user_id FROM comments WHERE id = ?";
    if ($stmt_check = $conn->prepare($sql_check_owner)) {
        $stmt_check->bind_param("i", $comment_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows == 1) {
            $row = $result_check->fetch_assoc();
            if ($row['user_id'] != $user_id) {
                $response['message'] = "Vous n'êtes pas autorisé à supprimer ce commentaire.";
                echo json_encode($response);
                exit;
            }
        } else {
            $response['message'] = "Commentaire introuvable.";
            echo json_encode($response);
            exit;
        }
        $stmt_check->close();
    } else {
        $response['message'] = "Erreur de préparation de la vérification du propriétaire: " . $conn->error;
        echo json_encode($response);
        exit;
    }

    // Supprimer le commentaire
    $sql_delete = "DELETE FROM comments WHERE id = ?";
    if ($stmt_delete = $conn->prepare($sql_delete)) {
        $stmt_delete->bind_param("i", $comment_id);
        if ($stmt_delete->execute()) {
            if ($stmt_delete->affected_rows > 0) {
                $response['success'] = true;
                $response['message'] = "Commentaire supprimé avec succès.";
                $_SESSION['comment_message'] = "Commentaire supprimé avec succès."; // Message pour watch.php
            } else {
                $response['message'] = "Commentaire non trouvé ou déjà supprimé.";
                $_SESSION['comment_message'] = "Commentaire non trouvé ou déjà supprimé.";
            }
        } else {
            $response['message'] = "Erreur lors de la suppression du commentaire: " . $stmt_delete->error;
            $_SESSION['comment_message'] = "Erreur lors de la suppression du commentaire.";
        }
        $stmt_delete->close();
    } else {
        $response['message'] = "Erreur de préparation de la requête de suppression: " . $conn->error;
        $_SESSION['comment_message'] = "Erreur de préparation de la requête de suppression.";
    }
} else {
    $response['message'] = "Requête invalide.";
}

$conn->close();
echo json_encode($response);
?>