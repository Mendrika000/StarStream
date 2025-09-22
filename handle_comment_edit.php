<?php
// handle_comment_edit.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier contient votre connexion $conn

header('Content-Type: application/json'); // Indique que la réponse est du JSON

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Vous devez être connecté pour modifier un commentaire.";
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['comment_id']) && isset($_POST['comment_text'])) {
    $comment_id = intval($_POST['comment_id']);
    $new_comment_text = trim($_POST['comment_text']);
    $user_id = $_SESSION['id']; // L'ID de l'utilisateur connecté

    if (empty($new_comment_text)) {
        $response['message'] = "Le commentaire ne peut pas être vide.";
        echo json_encode($response);
        exit;
    }

    // Vérifier si l'utilisateur est bien l'auteur du commentaire
    $sql_check_owner = "SELECT user_id FROM comments WHERE id = ?";
    if ($stmt_check = $conn->prepare($sql_check_owner)) {
        $stmt_check->bind_param("i", $comment_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows == 1) {
            $row = $result_check->fetch_assoc();
            if ($row['user_id'] != $user_id) {
                $response['message'] = "Vous n'êtes pas autorisé à modifier ce commentaire.";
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

    // Mettre à jour le commentaire
    $sql_update = "UPDATE comments SET comment_text = ?, created_at = NOW() WHERE id = ?"; // Mise à jour de created_at pour refléter la modification
    if ($stmt_update = $conn->prepare($sql_update)) {
        $stmt_update->bind_param("si", $new_comment_text, $comment_id);
        if ($stmt_update->execute()) {
            $response['success'] = true;
            $response['message'] = "Commentaire modifié avec succès.";
            $response['new_text'] = $new_comment_text; // Retourne le nouveau texte pour mise à jour du DOM
            $_SESSION['comment_message'] = "Commentaire modifié avec succès."; // Message pour watch.php
        } else {
            $response['message'] = "Erreur lors de la modification du commentaire: " . $stmt_update->error;
            $_SESSION['comment_message'] = "Erreur lors de la modification du commentaire.";
        }
        $stmt_update->close();
    } else {
        $response['message'] = "Erreur de préparation de la requête de modification: " . $conn->error;
        $_SESSION['comment_message'] = "Erreur de préparation de la requête de modification.";
    }
} else {
    $response['message'] = "Requête invalide.";
}

$conn->close();
echo json_encode($response);
?>