<?php
// admin_dashboard.php
session_start();
require_once 'config.php'; // Inclure le fichier de configuration de la base de données

// Vérifier si l'utilisateur est connecté ET s'il est admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

$username = htmlspecialchars($_SESSION["username"]);

// ====================================================================
// INITIALISATION DES VARIABLES POUR L'UPLOAD DE VIDÉO
// (Repris de votre upload.php et intégré ici)
// ====================================================================
$title = "";
$description = "";
$title_err = "";
$description_err = "";
$video_err = "";
$thumbnail_err = "";
$upload_success = "";
$genres_err = "";
$series_err = ""; // Nouvelle variable pour les erreurs de série
$all_genres = []; // Pour stocker tous les genres disponibles
$selected_genres = []; // Pour stocker les genres sélectionnés par l'utilisateur (en cas d'erreur de formulaire, pour pré-cocher)
$series_options = []; // Pour stocker toutes les séries disponibles
$selected_series_id = null; // Pour stocker la série sélectionnée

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
            $genres_err = "Erreur lors de la récupération des genres: " . $stmt_get_genres->error;
        }
        $stmt_get_genres->close();
    } else {
        $genres_err = "Erreur de préparation de la requête des genres: " . $conn->error;
    }

    // --- Récupérer toutes les séries disponibles pour affichage dans le formulaire ---
    $sql_get_series = "SELECT id, name FROM series ORDER BY name ASC";
    if ($stmt_get_series = $conn->prepare($sql_get_series)) {
        if ($stmt_get_series->execute()) {
            $result_series = $stmt_get_series->get_result();
            while ($row = $result_series->fetch_assoc()) {
                $series_options[] = $row;
            }
        } else {
            $series_err = "Erreur lors de la récupération des séries: " . $stmt_get_series->error;
        }
        $stmt_get_series->close();
    } else {
        $series_err = "Erreur de préparation de la requête des séries: " . $conn->error;
    }
}


// Traitement du formulaire d'upload lorsque soumis
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["upload_video"])) {

    // 1. Validation du titre
    if (empty(trim($_POST["title"]))) {
        $title_err = "Veuillez entrer un titre pour la vidéo.";
    } else {
        $title = trim($_POST["title"]);
    }

    // 2. Validation de la description
    if (empty(trim($_POST["description"]))) {
        $description_err = "Veuillez entrer une description pour la vidéo.";
    } else {
        $description = trim($_POST["description"]);
    }

    // 3. Traitement du fichier vidéo
    $video_filename = null;
    if (isset($_FILES["video_file"]) && $_FILES["video_file"]["error"] == 0) {
        $allowed_video_types = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-flv', 'video/x-ms-wmv', 'video/avi', 'video/mpeg', 'video/3gpp'];
        $file_type = mime_content_type($_FILES["video_file"]["tmp_name"]);

        if (in_array($file_type, $allowed_video_types)) {
            $video_filename = uniqid() . "-" . basename($_FILES["video_file"]["name"]);
            $target_video_file = "uploads/videos/" . $video_filename;

            if (!move_uploaded_file($_FILES["video_file"]["tmp_name"], $target_video_file)) {
                $video_err = "Erreur lors de l'upload de la vidéo.";
                $video_filename = null; // Réinitialiser pour ne pas tenter l'insertion BD
            }
        } else {
            $video_err = "Seuls les formats MP4, WebM ou Ogg sont autorisés pour les vidéos.";
        }
    } else {
        $video_err = "Veuillez sélectionner un fichier vidéo à uploader.";
    }

    // 4. Traitement du fichier miniature
    $thumbnail_filename = null;
    if (isset($_FILES["thumbnail_file"]) && $_FILES["thumbnail_file"]["error"] == 0) {
        $allowed_image_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = mime_content_type($_FILES["thumbnail_file"]["tmp_name"]);

        if (in_array($file_type, $allowed_image_types)) {
            $thumbnail_filename = uniqid() . "-" . basename($_FILES["thumbnail_file"]["name"]);
            $target_thumbnail_file = "uploads/thumbnails/" . $thumbnail_filename;

            if (!move_uploaded_file($_FILES["thumbnail_file"]["tmp_name"], $target_thumbnail_file)) {
                $thumbnail_err = "Erreur lors de l'upload de la miniature.";
                $thumbnail_filename = null; // Réinitialiser
            }
        } else {
            $thumbnail_err = "Seuls les formats JPEG, PNG ou GIF sont autorisés pour les miniatures.";
        }
    } else {
        $thumbnail_err = "Veuillez sélectionner une miniature à uploader.";
    }

    // 5. Traitement des genres sélectionnés
    if (isset($_POST['genres']) && is_array($_POST['genres'])) {
        $selected_genres = array_map('intval', $_POST['genres']);
        if (empty($selected_genres)) {
            $genres_err = "Veuillez sélectionner au moins un genre.";
        }
    } else {
        $genres_err = "Veuillez sélectionner au moins un genre.";
    }

    // 6. Traitement de la série sélectionnée
    $selected_series_id = null; // Initialiser à null
    if (isset($_POST["series_id"]) && !empty($_POST["series_id"])) {
        $selected_series_id = intval($_POST["series_id"]);
        // Optionnel: vérifier si $selected_series_id existe dans la base de données si nécessaire
    }


    // Vérifier les erreurs avant d'insérer dans la base de données
    if (empty($title_err) && empty($description_err) && empty($video_err) && empty($thumbnail_err) && empty($genres_err) && $video_filename && $thumbnail_filename && $conn) {

        $conn->begin_transaction(); // Commencer une transaction

        try {
            // Insérer la vidéo dans la table `videos`
            // La requête SQL est maintenant construite dynamiquement selon la présence d'une série
            $sql_insert_video = "INSERT INTO videos (title, description, filename, thumbnail, uploaded_by" . ($selected_series_id !== null ? ", series_id" : "") . ") VALUES (?, ?, ?, ?, ?" . ($selected_series_id !== null ? ", ?" : "") . ")";

            if ($stmt_video = $conn->prepare($sql_insert_video)) {
                $uploaded_by_id = $_SESSION["id"];

                if ($selected_series_id !== null) {
                    $stmt_video->bind_param("ssssii", $title, $description, $video_filename, $thumbnail_filename, $uploaded_by_id, $selected_series_id);
                } else {
                    // Si series_id est null, on n'inclut pas series_id dans la requête et on ne le lie pas
                    $stmt_video->bind_param("ssssi", $title, $description, $video_filename, $thumbnail_filename, $uploaded_by_id);
                }

                if ($stmt_video->execute()) {
                    $video_id = $conn->insert_id; // Récupère l'ID de la vidéo nouvellement insérée

                    // Insérer les associations vidéo-genres dans la table `video_genres`
                    if (!empty($selected_genres)) {
                        $sql_insert_genre = "INSERT INTO video_genres (video_id, genre_id) VALUES (?, ?)";
                        if ($stmt_genre = $conn->prepare($sql_insert_genre)) {
                            foreach ($selected_genres as $genre_id) {
                                $stmt_genre->bind_param("ii", $video_id, $genre_id);
                                $stmt_genre->execute();
                            }
                            $stmt_genre->close();
                        } else {
                            throw new Exception("Erreur de préparation de la requête genre: " . $conn->error);
                        }
                    }

                    $conn->commit(); // Valider la transaction
                    $upload_success = "La vidéo a été uploadée avec succès !";
                    // Réinitialiser les champs du formulaire après succès
                    $title = $description = "";
                    $selected_genres = [];
                    $selected_series_id = null; // Réinitialiser la sélection de série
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
        // Dans le cas d'erreurs, les champs du formulaire devraient conserver leurs valeurs
        if (isset($_POST["title"])) $title = $_POST["title"];
        if (isset($_POST["description"])) $description = $_POST["description"];
        if (isset($_POST['genres']) && is_array($_POST['genres'])) $selected_genres = array_map('intval', $_POST['genres']);
        if (isset($_POST["series_id"])) $selected_series_id = intval($_POST["series_id"]);
    }
}

// Vous pourriez commencer à récupérer quelques statistiques ici si vous le souhaitez
// Exemple : Compter le nombre de vidéos
$total_videos = 0;
if ($conn) {
    $sql_count_videos = "SELECT COUNT(id) AS total_videos FROM videos";
    if ($stmt = $conn->prepare($sql_count_videos)) {
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $total_videos = $row['total_videos'];
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Admin dashboard</title>
    <link rel="stylesheet" href="/assets/css/style.css">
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
            max-width: 900px;
            margin: 40px auto;
            background-color: #222;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            padding: 30px;
            min-height: 60vh; /* Pour que le footer ne remonte pas trop haut si peu de contenu */
        }

        h1 {
            color: #e50914;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.8em;
        }

        .welcome-message {
            text-align: center;
            font-size: 1.2em;
            color: #ccc;
            margin-bottom: 40px;
        }

        /* Styles pour l'upload form */
        .upload-form-section {
            margin-top: 50px;
            background-color: #2a2a2a;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #333;
        }

        .upload-form-section h2 {
            color: #e50914;
            text-align: center;
            margin-bottom: 25px;
            font-size: 2em;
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
        .form-group textarea,
        .form-group select { /* Ajout du style pour le select */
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
            width: 100%;
            padding: 8px 0;
            color: #ccc;
        }

        .form-group button[type="submit"] {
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

        .form-group button[type="submit"]:hover {
            background-color: #c40812;
        }

        .error-message {
            color: #ff4d4d;
            font-size: 0.9em;
            margin-top: 5px;
            margin-bottom: 10px;
            text-align: center;
        }

        .success-message {
            color: #4CAF50;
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
            accent-color: #e50914;
        }

        .genre-checkbox-item label {
            color: #e5e5e5;
            font-weight: normal;
            cursor: pointer;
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

        /* Styles pour les sections d'admin (actions et statistiques) */
        .admin-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .admin-button {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background-color: #333;
            border-radius: 8px;
            text-decoration: none;
            color: #e5e5e5;
            font-size: 1.3em;
            font-weight: bold;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            text-align: center;
            min-height: 120px;
        }

        .admin-button:hover {
            background-color: #e50914;
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.5);
        }

        .admin-button i {
            font-size: 2.5em;
            margin-bottom: 15px;
            color: #e50914;
            transition: color 0.3s ease;
        }

        .admin-button:hover i {
            color: white;
        }

        .stats-section {
            margin-top: 50px;
            background-color: #2a2a2a;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #333;
            text-align: center;
        }

        .stats-section h2 {
            color: #e50914;
            margin-bottom: 20px;
            font-size: 2em;
        }

        .stat-item {
            font-size: 1.3em;
            margin-bottom: 10px;
            color: #ccc;
        }

        .stat-item strong {
            color: #e5e5e5;
            font-size: 1.1em;
        }

        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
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

        button {
            text-align: center;
            margin-top: 20px;
            display: inline-block;
            background-color: #e50914;
            color: white;
            padding: 6px 15px;
            border-radius: 5px;
            text-decoration: none;
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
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
    </style>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main class="admin-dashboard-container">
        <h1><?php echo $strings['admin_dashboard_title']; ?></h1>
        <p class="welcome-message"><?php echo sprintf($strings['hello_admin'], $username); ?></p>
        <div class="admin-actions">
            <a href="manage_videos.php" class="admin-button">
                <?php echo $strings['manage_video']; ?>
            </a>
            <a href="manage_comment.php" class="admin-button">
                <?php echo $strings['manage_comment']; ?>
            </a>
            <a href="manage_users.php" class="admin-button">
                <?php echo $strings['page_title_manage_users']; ?>
            </a>
            <a href="manage_genres.php" class="admin-button">
                <?php echo $strings['page_title_manage_genres']; ?>
            </a>
            <a href="manage_series.php" class="admin-button">
                <?php echo $strings['manage_serie']; ?>
            </a>
            <a href="manage_video_genres.php" class="admin-button">
                <?php echo $strings['assign']; ?>
            </a>
        </div>


        <div class="upload-form-section">
            <h2><?php echo $strings['upload_video_title']; ?></h2>

            <?php if (!empty($upload_success)): ?>
                <div class="success-message"><?php echo $upload_success; ?></div>
            <?php endif; ?>
            <?php if (!empty($video_err) || !empty($thumbnail_err) || !empty($title_err) || !empty($description_err) || !empty($genres_err) || !empty($series_err)): ?>
                <div class="error-message">
                    <?php
                    echo $video_err . "<br>";
                    echo $thumbnail_err . "<br>";
                    echo $title_err . "<br>";
                    echo $description_err . "<br>";
                    echo $genres_err . "<br>";
                    echo $series_err;
                    ?>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title"><?php echo $strings['video_title_label']; ?> :</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description"><?php echo $strings['video_description_label']; ?> :</label>
                    <textarea id="description" name="description" required><?php echo htmlspecialchars($description); ?></textarea>
                </div>

                <div class="form-group">
                    <label><?php echo $strings['video_file_label']; ?></label>
                    <input type="file" name="video_file" id="video_file" accept="video/mp4,video/webm,video/ogg,video/quicktime,video/avi">
                    <span class="error-message"><?php echo $video_err; ?></span>
                </div>

                <div class="form-group">
                    <label for="thumbnail_file"><?php echo $strings['thumbnail_file_label']; ?> :</label>
                    <input type="file" id="thumbnail_file" name="thumbnail_file" accept="image/jpeg,image/png,image/gif" required>
                </div>

                <div class="form-group">
                    <label><?php echo $strings['video_genres_label']; ?> :</label>
                    <div class="genres-checkbox-grid">
                        <?php if (!empty($all_genres)): ?>
                            <?php foreach ($all_genres as $genre): ?>
                                <div class="genre-checkbox-item">
                                    <input type="checkbox" id="genre_<?php echo htmlspecialchars($genre['id']); ?>" name="genres[]" value="<?php echo htmlspecialchars($genre['id']); ?>"
                                        <?php 
                                        if (in_array($genre['id'], $selected_genres)) { 
                                            echo 'checked'; 
                                        } 
                                        ?>>
                                    <label for="genre_<?php echo htmlspecialchars($genre['id']); ?>"><?php echo htmlspecialchars($genre['name']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-genres-available"><?php echo $strings['no_genres_available']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="series_id"><?php echo $strings['series_label']; ?> :</label>
                    <select id="series_id" name="series_id">
                        <option value=""><?php echo $strings['no_series_option']; ?></option>
                        <?php foreach ($series_options as $series): ?>
                            <option value="<?php echo htmlspecialchars($series['id']); ?>" <?php echo ($selected_series_id == $series['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($series['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <button type="submit" name="upload_video"><?php echo $strings['upload_button']; ?></button>
                </div>
            </form>
        </div>

        <hr style="border-color: #444; margin: 40px 0;">

        
        <hr style="border-color: #444; margin: 40px 0;">

        <div class="stats-section">
            <h2><?php echo $strings['quick_stats_title']; ?></h2>
            <p class="stat-item"><?php echo $strings['total_videos']; ?> : <strong><?php echo $total_videos; ?></strong></p>
            </div>

    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>