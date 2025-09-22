<?php
// handle_reaction.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

header('Content-Type: application/json'); // Indique que la réponse sera en JSON

$response = [
    'success' => false,
    'message' => 'Une erreur inconnue est survenue.',
    'likes' => 0,
    'dislikes' => 0,
    'user_reaction' => 'none' // 'like', 'dislike', 'none'
];

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = 'Vous devez être connecté pour réagir.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION["id"];
$video_id = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;
$reaction_type = isset($_POST['reaction_type']) ? $_POST['reaction_type'] : ''; // 'like', 'dislike', ou 'none' pour annuler

if ($video_id <= 0 || !in_array($reaction_type, ['like', 'dislike', 'none'])) {
    $response['message'] = 'Données invalides fournies.';
    echo json_encode($response);
    exit();
}

try {
    $conn->begin_transaction(); // Commencer une transaction

    // 1. Supprimer toute réaction existante de cet utilisateur pour cette vidéo
    // MODIFICATION ICI : Utilisation de la table `reaction` et colonne `type`
    $sql_delete_reaction = "DELETE FROM reactions WHERE user_id = ? AND video_id = ?";
    if ($stmt_delete = $conn->prepare($sql_delete_reaction)) {
        $stmt_delete->bind_param("ii", $user_id, $video_id);
        $stmt_delete->execute();
        $stmt_delete->close();
    } else {
        throw new Exception("Erreur de préparation (DELETE) : " . $conn->error);
    }

    // 2. Insérer la nouvelle réaction si elle n'est pas 'none' (annulation)
    if ($reaction_type !== 'none') {
        // MODIFICATION ICI : Utilisation de la table `reaction` et colonne `type`
        $sql_insert_reaction = "INSERT INTO reactions (user_id, video_id, type) VALUES (?, ?, ?)";
        if ($stmt_insert = $conn->prepare($sql_insert_reaction)) {
            $stmt_insert->bind_param("iis", $user_id, $video_id, $reaction_type);
            $stmt_insert->execute();
            $stmt_insert->close();
            $response['user_reaction'] = $reaction_type;
        } else {
            throw new Exception("Erreur de préparation (INSERT) : " . $conn->error);
        }
    } else {
        $response['user_reaction'] = 'none'; // L'utilisateur a annulé sa réaction
    }

    // 3. Compter les likes et dislikes mis à jour
    $likes_count = 0;
    $dislikes_count = 0;
    // MODIFICATION ICI : Utilisation de la table `reaction` et colonne `type`
    $sql_count_reactions = "SELECT type, COUNT(*) as count FROM reactions WHERE video_id = ? GROUP BY type";
    if ($stmt_count = $conn->prepare($sql_count_reactions)) {
        $stmt_count->bind_param("i", $video_id);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        while ($row = $result_count->fetch_assoc()) {
            if ($row['type'] == 'like') { // Vérifie la colonne 'type'
                $likes_count = $row['count'];
            } elseif ($row['type'] == 'dislike') { // Vérifie la colonne 'type'
                $dislikes_count = $row['count'];
            }
        }
        $stmt_count->close();
    } else {
        throw new Exception("Erreur de préparation (COUNT) : " . $conn->error);
    }

    $conn->commit(); // Valider la transaction

    $response['success'] = true;
    $response['message'] = 'Réaction enregistrée avec succès.';
    $response['likes'] = $likes_count;
    $response['dislikes'] = $dislikes_count;

} catch (Exception $e) {
    $conn->rollback(); // Annuler la transaction en cas d'erreur
    $response['message'] = 'Erreur lors de l\'enregistrement de la réaction : ' . $e->getMessage();
} finally {
    if ($conn && $conn->ping()) {
        $conn->close();
    }
    echo json_encode($response);
    exit();
}
?>