<?php
// load_more_videos.php
require_once 'config.php';

header('Content-Type: application/json');

$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
$limit = 8;

$sql = "SELECT id, title, description, thumbnail, views FROM videos ORDER BY uploaded_at DESC LIMIT ? OFFSET ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ii", $limit, $offset);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $videos = [];
        while ($row = $result->fetch_assoc()) {
            $videos[] = $row;
        }
        echo json_encode($videos);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Erreur lors de l'exécution de la requête : " . $stmt->error]);
        error_log("Erreur lors de l'exécution de la requête (load_more_videos.php) : " . $stmt->error);
    }
    $stmt->close();
} else {
    http_response_code(500);
    echo json_encode(["error" => "Erreur de préparation de la requête : " . $conn->error]);
    error_log("Erreur de préparation de la requête (load_more_videos.php) : " . $conn->error);
}

$conn->close();
?>