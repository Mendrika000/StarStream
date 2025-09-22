<?php
// handle_favorite.php
session_start();
require_once 'config.php'; // Inclure le fichier de connexion à la base de données

header('Content-Type: application/json'); // Indique que la réponse sera du JSON

$response = ['success' => false, 'message' => ''];

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    $response['message'] = 'Vous devez être connecté pour gérer vos favoris.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION["id"];

// Vérifier si la requête est une méthode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $video_id = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : ''; // 'add' ou 'remove'

    if ($video_id <= 0) {
        $response['message'] = 'ID vidéo invalide.';
        echo json_encode($response);
        exit();
    }

    if (!($conn instanceof mysqli)) {
        $response['message'] = 'Erreur de connexion à la base de données.';
        echo json_encode($response);
        exit();
    }

    try {
        if ($action === 'add') {
            // Vérifier si déjà en favori pour éviter les doublons (bien que la contrainte UNIQUE le fasse déjà)
            $sql_check = "SELECT id FROM user_favorites WHERE user_id = ? AND video_id = ?";
            if ($stmt_check = $conn->prepare($sql_check)) {
                $stmt_check->bind_param("ii", $user_id, $video_id);
                $stmt_check->execute();
                $stmt_check->store_result();
                if ($stmt_check->num_rows > 0) {
                    // Déjà en favori, ne rien faire ou renvoyer un succès
                    $response['success'] = true;
                    $response['is_favorite'] = true;
                    $response['message'] = 'Vidéo déjà dans les favoris.';
                } else {
                    $sql_insert = "INSERT INTO user_favorites (user_id, video_id) VALUES (?, ?)";
                    if ($stmt_insert = $conn->prepare($sql_insert)) {
                        $stmt_insert->bind_param("ii", $user_id, $video_id);
                        if ($stmt_insert->execute()) {
                            $response['success'] = true;
                            $response['is_favorite'] = true;
                            $response['message'] = 'Vidéo ajoutée aux favoris.';
                        } else {
                            $response['message'] = 'Erreur lors de l\'ajout aux favoris : ' . $stmt_insert->error;
                        }
                        $stmt_insert->close();
                    } else {
                        $response['message'] = 'Erreur de préparation de la requête d\'ajout aux favoris : ' . $conn->error;
                    }
                }
                $stmt_check->close();
            } else {
                $response['message'] = 'Erreur de préparation de la vérification des favoris : ' . $conn->error;
            }

        } elseif ($action === 'remove') {
            $sql_delete = "DELETE FROM user_favorites WHERE user_id = ? AND video_id = ?";
            if ($stmt_delete = $conn->prepare($sql_delete)) {
                $stmt_delete->bind_param("ii", $user_id, $video_id);
                if ($stmt_delete->execute()) {
                    $response['success'] = true;
                    $response['is_favorite'] = false;
                    $response['message'] = 'Vidéo retirée des favoris.';
                } else {
                    $response['message'] = 'Erreur lors du retrait des favoris : ' . $stmt_delete->error;
                }
                $stmt_delete->close();
            } else {
                $response['message'] = 'Erreur de préparation de la requête de retrait des favoris : ' . $conn->error;
            }
        } else {
            $response['message'] = 'Action invalide.';
        }
    } catch (Exception $e) {
        $response['message'] = 'Une erreur inattendue est survenue : ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Méthode de requête non autorisée.';
}

// Fermer la connexion à la base de données
if ($conn instanceof mysqli && $conn->ping()) {
    $conn->close();
}

echo json_encode($response);
exit();

?>