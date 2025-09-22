<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = "Vous devez être connecté pour noter une vidéo.";
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION["id"];
$video_id = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;

if ($video_id <= 0 || $rating < 1 || $rating > 5) {
    $response['message'] = "Données de notation invalides.";
    echo json_encode($response);
    exit;
}

if (!($conn instanceof mysqli)) {
    $response['message'] = "Erreur de connexion à la base de données.";
    echo json_encode($response);
    exit;
}

// Insert or update the rating
// ON DUPLICATE KEY UPDATE permet de mettre à jour si l'utilisateur a déjà noté la vidéo
$sql_insert_update = "INSERT INTO video_ratings (user_id, video_id, rating) VALUES (?, ?, ?)
                      ON DUPLICATE KEY UPDATE rating = VALUES(rating), created_at = NOW()";

if ($stmt = $conn->prepare($sql_insert_update)) {
    $stmt->bind_param("iii", $user_id, $video_id, $rating);
    if ($stmt->execute()) {
        // Recalculate average rating and count for the video
        $sql_avg = "SELECT AVG(rating) as avg_rating, COUNT(rating) as num_ratings FROM video_ratings WHERE video_id = ?";
        if ($stmt_avg = $conn->prepare($sql_avg)) {
            $stmt_avg->bind_param("i", $video_id);
            $stmt_avg->execute();
            $result_avg = $stmt_avg->get_result();
            $avg_data = $result_avg->fetch_assoc();
            $stmt_avg->close();

            $response['success'] = true;
            $response['message'] = "Note enregistrée avec succès.";
            $response['average_rating'] = round($avg_data['avg_rating'], 1); // Arrondir à 1 décimale
            $response['rating_count'] = $avg_data['num_ratings'];
        } else {
            $response['message'] = "Erreur lors du calcul de la note moyenne.";
        }
    } else {
        $response['message'] = "Erreur lors de l'enregistrement de la note: " . $stmt->error;
    }
    $stmt->close();
} else {
    $response['message'] = "Erreur de préparation de la requête de notation: " . $conn->error;
}

$conn->close();
echo json_encode($response);
?>