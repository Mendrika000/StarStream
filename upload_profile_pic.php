<?php
// upload_profile_pic.php
require_once 'config.php'; // Your database connection file
session_start();

// Rediriger si l'utilisateur n'est pas connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$username = $_SESSION["username"];
$uploadDir = 'uploads/'; // Directory to store uploaded images

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["profile_pic"])) {
    $file = $_FILES["profile_pic"];

    // Check for upload errors
    if ($file["error"] !== UPLOAD_ERR_OK) {
        $_SESSION['upload_error'] = "Erreur lors de l'upload du fichier : " . $file["error"];
        header("location: profile.php");
        exit;
    }

    // Get file extension
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    // Generate a unique file name to prevent overwrites and security issues
    $fileName = uniqid() . '.' . $imageFileType;
    $targetFilePath = $uploadDir . $fileName;

    // Allow certain file formats
    $allowedTypes = array('jpg', 'jpeg', 'png', 'gif');
    if (!in_array($imageFileType, $allowedTypes)) {
        $_SESSION['upload_error'] = "Seuls les formats JPG, JPEG, PNG et GIF sont autorisés.";
        header("location: profile.php");
        exit;
    }

    // Verify file size (e.g., max 5MB)
    if ($file["size"] > 5 * 1024 * 1024) { // 5MB
        $_SESSION['upload_error'] = "La taille du fichier est trop grande. Maximum 5MB.";
        header("location: profile.php");
        exit;
    }

    // Check if image file is an actual image or fake image
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        $_SESSION['upload_error'] = "Le fichier n'est pas une image.";
        header("location: profile.php");
        exit;
    }

    // Try to upload file
    if (move_uploaded_file($file["tmp_name"], $targetFilePath)) {
        // Update the database with the new profile picture path
        $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE username = ?");
        $stmt->bind_param("ss", $fileName, $username);
        if ($stmt->execute()) {
            $_SESSION['profile_picture'] = $fileName; // Update session variable if needed
            $_SESSION['upload_success'] = "Photo de profil mise à jour avec succès.";
        } else {
            $_SESSION['upload_error'] = "Erreur lors de la mise à jour de la base de données : " . $conn->error;
        }
        $stmt->close();
    } else {
        $_SESSION['upload_error'] = "Erreur lors de l'upload de l'image.";
    }
} else {
    $_SESSION['upload_error'] = "Aucun fichier n'a été sélectionné pour l'upload.";
}

$conn->close();
header("location: profile.php");
exit;
?>