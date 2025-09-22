<?php
// upload.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

// ====================================================================
// INITIALISATION DES VARIABLES - C'EST CRUCIAL POUR ÉVITER LES WARNINGS
// ====================================================================
$title = "";
$description = "";
$title_err = "";
$description_err = "";
$video_err = "";
$thumbnail_err = "";
$upload_success = "";
$genres_err = "";
$all_genres = []; // Pour stocker tous les genres disponibles
$selected_genres = []; // Pour stocker les genres sélectionnés par l'utilisateur (en cas d'erreur de formulaire, pour pré-cocher)

// --- Récupérer tous les genres disponibles pour affichage dans le formulaire ---
if ($conn) {
    $sql_get_genres = "SELECT id, name FROM genres ORDER BY name ASC";
    if ($stmt_get_genres = $conn->prepare($sql_get_genres)) {
        if ($stmt_get_genres->execute()) {
            $result_genres = $stmt_get_genres->get_result();
            while ($row = $result_genres->fetch_assoc()) {
                $all_genres[] = $row;
            }
        } else {
            $genres_err = "Erreur lors de la récupération des genres : " . $stmt_get_genres->error;
        }
        $stmt_get_genres->close();
    } else {
        $genres_err = "Erreur de préparation de la requête des genres : " . $conn->error;
    }
} else {
    $genres_err = "Erreur de connexion à la base de données.";
}


// Traitement du formulaire lorsque soumis
// AJOUT DE LA CONDITION isset($_POST["upload_video"]) POUR MIEUX DÉTECTER LA SOUMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["upload_video"])) {
    
    if (isset($_POST["title"]) && !empty(trim($_POST["title"]))) {
        $title = trim($_POST["title"]);
    } else {
        $title_err = "Veuillez entrer un titre pour la vidéo.";
    }

    // 2. Validation de la description - ACCÈS SÉCURISÉ AUX DONNÉES POST
    if (isset($_POST["description"]) && !empty(trim($_POST["description"]))) {
        $description = trim($_POST["description"]);
    } else {
        $description_err = "Veuillez entrer une description.";
    }

    // 3. Traitement de l'upload du fichier vidéo - ACCÈS SÉCURISÉ AUX DONNÉES FILES
    $video_filename = null;
    if (isset($_FILES["video_file"]) && $_FILES["video_file"]["error"] == 0) {
        $allowed_video_types = ['video/mp4', 'video/webm', 'video/ogg'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE); // Utiliser FileInfo pour une détection de type plus robuste
        $file_type = finfo_file($finfo, $_FILES["video_file"]["tmp_name"]);
        finfo_close($finfo);

        if (in_array($file_type, $allowed_video_types)) {
            $video_filename = uniqid() . "_" . basename($_FILES["video_file"]["name"]);
            $target_video_path = "uploads/videos/" . $video_filename;
            // Assurer que le répertoire existe
            if (!is_dir("uploads/videos/")) {
                mkdir("uploads/videos/", 0777, true);
            }
            if (!move_uploaded_file($_FILES["video_file"]["tmp_name"], $target_video_path)) {
                $video_err = "Erreur lors du déplacement du fichier vidéo. Vérifiez les permissions du dossier 'uploads/videos'.";
                $video_filename = null; // En cas d'échec du déplacement
            }
        } else {
            $video_err = "Seuls les fichiers MP4, WebM et OGG sont autorisés pour la vidéo. Type détecté: " . $file_type;
        }
    } else {
        $video_err = "Veuillez sélectionner un fichier vidéo à uploader. Code d'erreur: " . (isset($_FILES["video_file"]["error"]) ? $_FILES["video_file"]["error"] : 'N/A');
    }

    // 4. Traitement de l'upload de la miniature - ACCÈS SÉCURISÉ AUX DONNÉES FILES
    $thumbnail_filename = null;
    if (isset($_FILES["thumbnail_file"]) && $_FILES["thumbnail_file"]["error"] == 0) {
        $allowed_image_types = ['image/jpeg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE); // Utiliser FileInfo
        $file_type = finfo_file($finfo, $_FILES["thumbnail_file"]["tmp_name"]);
        finfo_close($finfo);

        if (in_array($file_type, $allowed_image_types)) {
            $thumbnail_filename = uniqid() . "_" . basename($_FILES["thumbnail_file"]["name"]);
            $target_thumbnail_path = "uploads/thumbnails/" . $thumbnail_filename;
            // Assurer que le répertoire existe
            if (!is_dir("uploads/thumbnails/")) {
                mkdir("uploads/thumbnails/", 0777, true);
            }
            if (!move_uploaded_file($_FILES["thumbnail_file"]["tmp_name"], $target_thumbnail_path)) {
                $thumbnail_err = "Erreur lors du déplacement du fichier miniature. Vérifiez les permissions du dossier 'uploads/thumbnails'.";
                $thumbnail_filename = null; // En cas d'échec du déplacement
            }
        } else {
            $thumbnail_err = "Seuls les fichiers JPG, PNG et GIF sont autorisés pour la miniature. Type détecté: " . $file_type;
        }
    } else {
        $thumbnail_err = "Veuillez sélectionner un fichier miniature à uploader. Code d'erreur: " . (isset($_FILES["thumbnail_file"]["error"]) ? $_FILES["thumbnail_file"]["error"] : 'N/A');
    }

    // 5. Traitement des genres sélectionnés
    if (isset($_POST['genres']) && is_array($_POST['genres'])) {
        $selected_genres = array_map('intval', $_POST['genres']); // Convertir en entiers pour sécurité
        if (empty($selected_genres)) {
            $genres_err = "Veuillez sélectionner au moins un genre.";
        }
    } else {
        $selected_genres = []; // Aucune sélection ou format incorrect
        $genres_err = "Veuillez sélectionner au moins un genre.";
    }


    // Vérifier les erreurs avant d'insérer dans la base de données
    if (empty($title_err) && empty($description_err) && empty($video_err) && empty($thumbnail_err) && !empty($selected_genres) && $video_filename && $thumbnail_filename && $conn) {
        
        $conn->begin_transaction(); // Commencer une transaction

        try {
            // Insérer la vidéo dans la table `videos`
            // NOTE: La colonne 'duration' n'est pas gérée dans ce script. Elle sera laissée à sa valeur par défaut ou NULL.
            $sql_insert_video = "INSERT INTO videos (title, description, filename, thumbnail, uploaded_by) VALUES (?, ?, ?, ?, ?)";
            if ($stmt_video = $conn->prepare($sql_insert_video)) {
                $uploaded_by_id = $_SESSION["id"]; // Assurez-vous que l'ID de l'utilisateur est stocké en session
                $stmt_video->bind_param("ssssi", $title, $description, $video_filename, $thumbnail_filename, $uploaded_by_id);
                
                if ($stmt_video->execute()) {
                    $video_id = $conn->insert_id; // Récupère l'ID de la vidéo nouvellement insérée

                    // Insérer les genres sélectionnés dans video_genres
                    if (!empty($selected_genres)) {
                        $sql_insert_genres = "INSERT INTO video_genres (video_id, genre_id) VALUES (?, ?)";
                        if ($stmt_insert_genres = $conn->prepare($sql_insert_genres)) {
                            foreach ($selected_genres as $genre_id) {
                                // Assurez-vous que l'ID du genre est un entier valide
                                if ($genre_id > 0) { // S'assurer que l'ID n'est pas 0 ou négatif après intval
                                    $stmt_insert_genres->bind_param("ii", $video_id, $genre_id);
                                    // Exécuter et vérifier chaque insertion de genre
                                    if (!$stmt_insert_genres->execute()) {
                                        throw new Exception("Erreur lors de l'insertion du genre " . $genre_id . ": " . $stmt_insert_genres->error);
                                    }
                                }
                            }
                            $stmt_insert_genres->close();
                        } else {
                            throw new Exception("Erreur de préparation pour l'insertion des genres: " . $conn->error);
                        }
                    }

                    $conn->commit(); // Valider la transaction
                    $upload_success = "La vidéo a été uploadée avec succès !";
                    // Réinitialiser les champs du formulaire après succès
                    $title = $description = "";
                    $selected_genres = []; // Réinitialiser les genres sélectionnés aussi

                } else {
                    throw new Exception("Erreur lors de l'insertion de la vidéo: " . $stmt_video->error);
                }
                $stmt_video->close();
            } else {
                throw new Exception("Erreur de préparation de la requête vidéo: " . $conn->error);
            }
        } catch (Exception $e) {
            $conn->rollback(); // Annuler la transaction en cas d'erreur
            $video_err = $e->getMessage();
            // Supprimer les fichiers uploadés si la transaction échoue
            if ($video_filename && file_exists("uploads/videos/" . $video_filename)) {
                unlink("uploads/videos/" . $video_filename);
            }
            if ($thumbnail_filename && file_exists("uploads/thumbnails/" . $thumbnail_filename)) {
                unlink("uploads/thumbnails/" . $thumbnail_filename);
            }
        }
    } else {
         // Si le formulaire n'est pas soumis correctement ou contient des erreurs initiales
         // Les messages d'erreur $title_err, $description_err, etc. seront déjà définis.
         // Pas besoin de définir $upload_success ici.
    }
}

// Fermer la connexion à la base de données si elle est ouverte et n'est pas utilisée ailleurs
if ($conn && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Uploader une Vidéo - Administration AnimZe</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles génériques (header/footer) à reprendre ou à mettre dans style.css */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #141414;
            color: #e5e5e5;
        }

        header {
            background-color: #000;
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
        }

        .logo {
            color: #e50914;
            font-size: 2em;
            font-weight: bold;
            text-decoration: none;
        }

        nav a {
            color: #e5e5e5;
            text-decoration: none;
            margin: 0 15px;
            font-size: 1.1em;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #b3b3b3;
        }

        .admin-dashboard-container {
            max-width: 800px;
            margin: 40px auto;
            background-color: #222;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            padding: 30px;
        }

        h1 {
            color: #e50914;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #e5e5e5;
            font-weight: bold;
            font-size: 1.1em;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: calc(100% - 22px);
            padding: 12px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input[type="file"] {
            width: 100%; /* Permet une meilleure intégration visuelle */
            padding: 8px 0;
            color: #ccc;
        }

        .form-group button {
            background-color: #e50914;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-size: 1.1em;
            cursor: pointer;
            transition: background-color 0.3s ease;
            width: 100%;
        }

        .form-group button:hover {
            background-color: #c40812;
        }

        .error-message {
            color: #ff4d4d;
            font-size: 0.9em;
            margin-top: 5px;
            margin-bottom: 10px;
        }

        .success-message {
            color: #4CAF50; /* Vert pour le succès */
            font-size: 1em;
            margin-top: 15px;
            margin-bottom: 15px;
            text-align: center;
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #badbcc;
        }

        /* Styles pour la grille des genres (cases à cocher) */
        .genres-checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }

        .genre-checkbox-item {
            display: flex;
            align-items: center;
            background-color: #333;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #444;
        }

        .genre-checkbox-item input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            accent-color: #e50914; /* Couleur de la case cochée */
        }

        .genre-checkbox-item label {
            color: #e5e5e5;
            font-weight: normal;
            cursor: pointer;
        }

        header {
    
    position: fixed;
    top: 0;          
    left: 0;         
    width: 95%;    
    z-index: 100;
    background-color: #000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.5);
    border-bottom: 1px solid #222;
}

main {
        opacity: 0; /* Commence invisible */
        animation: fadeIn 1s ease-out forwards; /* Anime en 0.6 secondes */
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
            
        }
    }

body {
    padding-top: 80px;
}


body, html {
    margin: 0;
    padding: 0; 
}


main {
    padding-top: 80px;
}

        .auth a, .user-menu a {
            color: #e5e5e5;
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 15px;
            border-radius: 5px;
            border: 1px solid #e5e5e5;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .auth a:hover, .user-menu a:hover {
            background-color: #e5e5e5;
            color: #000;
        }

        .no-genres-available {
            text-align: center;
            color: #ccc;
            font-style: italic;
            margin-top: 20px;
        }
        .no-genres-available a {
            color: #e50914;
            text-decoration: none;
        }
        .no-genres-available a:hover {
            text-decoration: underline;
        }

        /* Styles pour le menu utilisateur (dropdown) - Inclus ici pour persistance */
        .user-menu {
            position: relative;
            display: inline-block;
        }

        .user-menu .dropdown-content {
            display: none;
            position: absolute;
            background-color: #2a2a2a;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.8);
            z-index: 1;
            right: 0;
            border-radius: 5px;
            overflow: hidden;
        }

        .user-menu .dropdown-content a {
            color: #e5e5e5;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border: none;
            margin: 0;
            text-align: left;
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
        }
    </style>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main class="admin-dashboard-container">
        <h1>Uploader une Nouvelle Vidéo</h1>

        <?php if (!empty($upload_success)): ?>
            <div class="success-message"><?php echo $upload_success; ?></div>
        <?php endif; ?>
        <?php if (!empty($video_err) || !empty($thumbnail_err) || !empty($title_err) || !empty($description_err) || !empty($genres_err)): ?>
            <div class="error-message">
                <?php
                echo $video_err . "<br>";
                echo $thumbnail_err . "<br>";
                echo $title_err . "<br>";
                echo $description_err . "<br>";
                echo $genres_err;
                ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Titre de la vidéo :</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description :</label>
                <textarea id="description" name="description" required><?php echo htmlspecialchars($description); ?></textarea>
            </div>

            <div class="form-group">
                <label for="video_file">Fichier Vidéo (MP4, WebM, OGG) :</label>
                <input type="file" id="video_file" name="video_file" accept="video/mp4,video/webm,video/ogg" required>
            </div>

            <div class="form-group">
                <label for="thumbnail_file">Miniature (JPG, PNG, GIF) :</label>
                <input type="file" id="thumbnail_file" name="thumbnail_file" accept="image/jpeg,image/png,image/gif" required>
            </div>

            <div class="form-group">
                <label>Genres :</label>
                <div class="genres-checkbox-grid">
                    <?php if (!empty($all_genres)): ?>
                        <?php foreach ($all_genres as $genre): ?>
                            <div class="genre-checkbox-item">
                                <input type="checkbox" id="genre_<?php echo htmlspecialchars($genre['id']); ?>" name="genres[]" value="<?php echo htmlspecialchars($genre['id']); ?>"
                                    <?php 
                                    // Permet de garder les cases cochées si le formulaire est soumis avec une erreur
                                    if (in_array($genre['id'], $selected_genres)) { 
                                        echo 'checked'; 
                                    } 
                                    ?>>
                                <label for="genre_<?php echo htmlspecialchars($genre['id']); ?>"><?php echo htmlspecialchars($genre['name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-genres-available">Aucun genre n'est disponible. Veuillez <a href="manage_genres.php">ajouter des genres</a> d'abord.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" name="upload_video">Uploader la Vidéo</button>
            </div>
        </form>
    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>