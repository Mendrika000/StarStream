<?php
// edit_video.php
session_start();
require_once 'config.php'; // Inclure le fichier de connexion à la base de données

// Vérifier si l'utilisateur est connecté ET s'il est admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

// ====================================================================\
// INITIALISATION DES VARIABLES ET MESSAGES
// ====================================================================\
$video_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$video = null; // Contiendra les données de la vidéo à modifier
$all_genres = []; // Tous les genres disponibles pour les checkboxes
$selected_genres = []; // Genres actuellement associés à cette vidéo
$title = $description = $current_video_filename = $current_thumbnail_filename = "";
$title_err = $description_err = $video_file_err = $thumbnail_file_err = $genres_err = $general_err = "";
$success_message = "";

// ====================================================================\
// 1. RÉCUPÉRATION DES DONNÉES DE LA VIDÉO ET DES GENRES ASSOCIÉS
// ====================================================================\
if ($video_id > 0) {
    if ($conn) {
        // Récupérer les informations de la vidéo
        $sql_get_video = "SELECT id, title, description, filename, thumbnail FROM videos WHERE id = ?";
        if ($stmt = $conn->prepare($sql_get_video)) {
            $stmt->bind_param("i", $video_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 1) {
                $video = $result->fetch_assoc();
                $title = htmlspecialchars($video['title']);
                $description = htmlspecialchars($video['description']);
                $current_video_filename = htmlspecialchars($video['filename']);
                $current_thumbnail_filename = htmlspecialchars($video['thumbnail']);
            } else {
                $general_err = "Vidéo non trouvée.";
                $video_id = 0; // Invalide l'ID si non trouvée
            }
            $stmt->close();
        } else {
            $general_err = "Erreur de préparation de la requête de récupération vidéo: " . $conn->error;
        }

        // Récupérer tous les genres disponibles
        $sql_get_all_genres = "SELECT id, name FROM genres ORDER BY name ASC";
        if ($result_genres = $conn->query($sql_get_all_genres)) {
            while ($row = $result_genres->fetch_assoc()) {
                $all_genres[] = $row;
            }
            $result_genres->free();
        } else {
            $general_err .= " Erreur lors de la récupération des genres disponibles: " . $conn->error;
        }

        // Récupérer les genres actuellement associés à cette vidéo
        if ($video_id > 0) { // S'assurer que la vidéo a été trouvée
            $sql_get_selected_genres = "SELECT genre_id FROM video_genres WHERE video_id = ?";
            if ($stmt_selected_genres = $conn->prepare($sql_get_selected_genres)) {
                $stmt_selected_genres->bind_param("i", $video_id);
                $stmt_selected_genres->execute();
                $result_selected_genres = $stmt_selected_genres->get_result();
                while ($row = $result_selected_genres->fetch_assoc()) {
                    $selected_genres[] = $row['genre_id'];
                }
                $stmt_selected_genres->close();
            } else {
                $general_err .= " Erreur de préparation de la requête des genres de la vidéo: " . $conn->error;
            }
        }
    } else {
        $general_err = "Erreur : Impossible de se connecter à la base de données.";
    }
} else {
    $general_err = "ID de vidéo non spécifié ou invalide.";
}

// ====================================================================\
// 2. TRAITEMENT DE LA SOUMISSION DU FORMULAIRE DE MODIFICATION
// ====================================================================\
if ($_SERVER["REQUEST_METHOD"] == "POST" && $video_id > 0 && empty($general_err)) {
    // Valider le titre
    if (empty(trim($_POST["title"]))) {
        $title_err = "Veuillez entrer un titre pour la vidéo.";
    } else {
        $title = trim($_POST["title"]);
    }

    // Valider la description
    $description = trim($_POST["description"]); // La description peut être vide

    // Valider les genres sélectionnés
    $new_selected_genres = [];
    if (isset($_POST['genres']) && is_array($_POST['genres'])) {
        foreach ($_POST['genres'] as $genre_id) {
            $new_selected_genres[] = intval($genre_id);
        }
    }
    if (empty($new_selected_genres)) {
        $genres_err = "Veuillez sélectionner au moins un genre.";
    }


    // Gestion de l'upload du nouveau fichier vidéo (si un nouveau est sélectionné)
    $new_video_filename = $current_video_filename;
    $video_target_dir = "uploads/videos/";
    if (isset($_FILES["video_file"]) && $_FILES["video_file"]["error"] == 0) {
        $allowed_video_types = ['video/mp4', 'video/webm', 'video/ogg'];
        $max_video_size = 500 * 1024 * 1024; // 500 MB

        if (in_array($_FILES["video_file"]["type"], $allowed_video_types) && $_FILES["video_file"]["size"] <= $max_video_size) {
            // Créer un nom de fichier unique pour la vidéo
            $new_video_filename = uniqid('video_', true) . '.' . pathinfo($_FILES["video_file"]["name"], PATHINFO_EXTENSION);
            $video_target_file = $video_target_dir . $new_video_filename;

            if (!is_dir($video_target_dir)) {
                mkdir($video_target_dir, 0777, true);
            }

            if (!move_uploaded_file($_FILES["video_file"]["tmp_name"], $video_target_file)) {
                $video_file_err = "Désolé, une erreur s'est produite lors de l'upload de votre fichier vidéo.";
                $new_video_filename = $current_video_filename; // Revert si l'upload échoue
            } else {
                // Supprimer l'ancienne vidéo si le nouvel upload est réussi et qu'il y en avait une différente
                if ($current_video_filename && $current_video_filename !== $new_video_filename && file_exists($video_target_dir . $current_video_filename)) {
                    unlink($video_target_dir . $current_video_filename);
                }
            }
        } else {
            $video_file_err = "Le fichier vidéo n'est pas au bon format (MP4, WebM, Ogg) ou est trop volumineux (max 500MB).";
        }
    }


    // Gestion de l'upload de la nouvelle miniature (si une nouvelle est sélectionnée)
    $new_thumbnail_filename = $current_thumbnail_filename;
    $thumbnail_target_dir = "uploads/thumbnails/";
    if (isset($_FILES["thumbnail_file"]) && $_FILES["thumbnail_file"]["error"] == 0) {
        $allowed_thumbnail_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_thumbnail_size = 5 * 1024 * 1024; // 5 MB

        if (in_array($_FILES["thumbnail_file"]["type"], $allowed_thumbnail_types) && $_FILES["thumbnail_file"]["size"] <= $max_thumbnail_size) {
            // Créer un nom de fichier unique pour la miniature
            $new_thumbnail_filename = uniqid('thumb_', true) . '.' . pathinfo($_FILES["thumbnail_file"]["name"], PATHINFO_EXTENSION);
            $thumbnail_target_file = $thumbnail_target_dir . $new_thumbnail_filename;

            if (!is_dir($thumbnail_target_dir)) {
                mkdir($thumbnail_target_dir, 0777, true);
            }

            if (!move_uploaded_file($_FILES["thumbnail_file"]["tmp_name"], $thumbnail_target_file)) {
                $thumbnail_file_err = "Désolé, une erreur s'est produite lors de l'upload de votre fichier miniature.";
                $new_thumbnail_filename = $current_thumbnail_filename; // Revert si l'upload échoue
            } else {
                // Supprimer l'ancienne miniature si le nouvel upload est réussi et qu'il y en avait une différente
                if ($current_thumbnail_filename && $current_thumbnail_filename !== $new_thumbnail_filename && file_exists($thumbnail_target_dir . $current_thumbnail_filename)) {
                    unlink($thumbnail_target_dir . $current_thumbnail_filename);
                }
            }
        } else {
            $thumbnail_file_err = "Le fichier miniature n'est pas au bon format (JPG, PNG, GIF) ou est trop volumineux (max 5MB).";
        }
    }


    // Si aucune erreur de validation ou d'upload de fichiers
    if (empty($title_err) && empty($description_err) && empty($video_file_err) && empty($thumbnail_file_err) && empty($genres_err)) {
        if ($conn) {
            // Démarre une transaction pour s'assurer que tout est mis à jour ou rien du tout
            $conn->begin_transaction();
            $transaction_successful = true;

            // Mettre à jour les informations de base de la vidéo
            $sql_update_video = "UPDATE videos SET title = ?, description = ?, filename = ?, thumbnail = ? WHERE id = ?";
            if ($stmt_update_video = $conn->prepare($sql_update_video)) {
                $stmt_update_video->bind_param("ssssi", $title, $description, $new_video_filename, $new_thumbnail_filename, $video_id);
                if (!$stmt_update_video->execute()) {
                    $general_err = "Erreur lors de la mise à jour des informations de la vidéo : " . $stmt_update_video->error;
                    $transaction_successful = false;
                }
                $stmt_update_video->close();
            } else {
                $general_err = "Erreur de préparation de la requête de mise à jour vidéo : " . $conn->error;
                $transaction_successful = false;
            }

            // Mettre à jour les genres associés
            if ($transaction_successful) {
                // Supprimer les anciennes associations de genres
                $sql_delete_genres = "DELETE FROM video_genres WHERE video_id = ?";
                if ($stmt_delete_genres = $conn->prepare($sql_delete_genres)) {
                    $stmt_delete_genres->bind_param("i", $video_id);
                    if (!$stmt_delete_genres->execute()) {
                        $general_err = "Erreur lors de la suppression des anciens genres : " . $stmt_delete_genres->error;
                        $transaction_successful = false;
                    }
                    $stmt_delete_genres->close();
                } else {
                    $general_err = "Erreur de préparation de la requête de suppression de genres : " . $conn->error;
                    $transaction_successful = false;
                }
            }

            if ($transaction_successful && !empty($new_selected_genres)) {
                // Insérer les nouvelles associations de genres
                $sql_insert_genre = "INSERT INTO video_genres (video_id, genre_id) VALUES (?, ?)";
                if ($stmt_insert_genre = $conn->prepare($sql_insert_genre)) {
                    foreach ($new_selected_genres as $genre_id) {
                        $stmt_insert_genre->bind_param("ii", $video_id, $genre_id);
                        if (!$stmt_insert_genre->execute()) {
                            $general_err = "Erreur lors de l'insertion d'un nouveau genre : " . $stmt_insert_genre->error;
                            $transaction_successful = false;
                            break; // Sortir de la boucle si une insertion échoue
                        }
                    }
                    $stmt_insert_genre->close();
                } else {
                    $general_err = "Erreur de préparation de la requête d'insertion de genre : " . $conn->error;
                    $transaction_successful = false;
                }
            }

            // Finaliser la transaction
            if ($transaction_successful) {
                $conn->commit();
                $success_message = "La vidéo a été mise à jour avec succès !";
                // Recharger les données de la vidéo après la mise à jour pour refléter les changements
                // et mettre à jour les variables du formulaire pour éviter des re-soumissions non-désirées
                // Redirection ou re-requête des données
                header("Location: edit_video.php?id=" . $video_id . "&success=1");
                exit();
            } else {
                $conn->rollback();
                // Assurez-vous que $general_err contient déjà le message d'erreur spécifique
            }
        } else {
            $general_err = "Erreur : Impossible de se connecter à la base de données.";
        }
    }
    // Si des erreurs de validation persistent, on ne fait pas de redirection, et les messages d'erreur s'afficheront
}

// Recharger les genres sélectionnés si le formulaire a été soumis avec des erreurs
if ($_SERVER["REQUEST_METHOD"] == "POST" && (!empty($title_err) || !empty($description_err) || !empty($video_file_err) || !empty($thumbnail_file_err) || !empty($genres_err))) {
    $selected_genres = $new_selected_genres; // Utiliser les genres sélectionnés par l'utilisateur lors de la soumission échouée
}

// Vérifier si un message de succès a été passé après une redirection
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "La vidéo a été mise à jour avec succès !";
}

// Fermer la connexion à la base de données (si elle n'est pas déjà fermée)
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
    <title>Modifier Vidéo Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles communs (Header, Footer, etc. - à idéalement déplacer dans style.css) */
        body { font-family: Arial, sans-serif; margin: 0; background-color: #141414; color: #e5e5e5; line-height: 1.6; }
        header { background-color: #000; padding: 0px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #222; }
        .logo { color: #e50914; font-size: 2em; font-weight: bold; text-decoration: none; }
        nav a { color: #e5e5e5; text-decoration: none; margin: 0 15px; font-size: 1.1em; transition: color 0.3s ease; }
        nav a:hover { color: #b3b3b3; }
        .search-bar input { padding: 8px; border-radius: 5px; border: 1px solid #555; background-color: #333; color: #e5e5e5; }
        .search-bar button { padding: 8px 15px; border-radius: 5px; border: none; background-color: #e50914; color: white; cursor: pointer; transition: background-color 0.3s ease; }
        .search-bar button:hover { background-color: #ff0b16; }
        .auth a { color: #e5e5e5; text-decoration: none; margin-left: 15px; transition: color 0.3s ease; }
        .auth a:hover { color: #b3b3b3; }
        .user-menu { position: relative; display: inline-block; }
        .user-menu .dropdown-content { display: none; position: absolute; background-color: #2a2a2a; min-width: 160px; box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.8); z-index: 1; right: 0; border-radius: 5px; overflow: hidden; top: calc(100% + 5px); }
        .user-menu .dropdown-content a { color: #e5e5e5; padding: 12px 16px; text-decoration: none; display: block; border: none; margin: 0; text-align: left; transition: background-color 0.3s ease, color 0.3s ease; }
        .user-menu .dropdown-content a:hover { background-color: #e50914; color: white; }
        .user-menu:hover .dropdown-content { display: block; }
        footer { background-color: #000; text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #222; color: #b3b3b3; }

        /* Styles spécifiques à edit_video.php */
        main {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background-color: #1a1a1a;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.5);
        }

        h2 {
            color: #e50914;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2em;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #e5e5e5;
            font-weight: bold;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: calc(100% - 20px);
            padding: 10px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-group input[type="file"] {
            width: 100%;
            padding: 10px 0;
            color: #e5e5e5;
            background-color: #333;
            border: 1px solid #555;
            border-radius: 5px;
            cursor: pointer;
        }
        .form-group input[type="file"]::-webkit-file-upload-button {
            background-color: #e50914;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 15px;
            transition: background-color 0.3s ease;
        }
        .form-group input[type="file"]::-webkit-file-upload-button:hover {
            background-color: #ff0b16;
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

        .current-files {
            display: flex;
            align-items: center;
            margin-top: 10px;
            gap: 15px;
            color: #bbb;
            font-size: 0.9em;
        }
        .current-files img {
            max-width: 100px;
            height: auto;
            border-radius: 5px;
            border: 1px solid #444;
        }

        .genre-checkboxes {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 20px;
            background-color: #2a2a2a;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #444;
        }

        .genre-checkbox-item {
            display: flex;
            align-items: center;
            flex-basis: calc(33% - 20px); /* 3 colonnes sur desktop */
        }
        .genre-checkbox-item input[type="checkbox"] {
            margin-right: 8px;
            width: 18px;
            height: 18px;
            accent-color: #e50914; /* Couleur de la case cochée */
        }
        .genre-checkbox-item label {
            margin-bottom: 0;
            color: #e5e5e5;
            font-weight: normal;
        }

        .form-group button[type="submit"] {
            background-color: #e50914;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            transition: background-color 0.3s ease;
            width: 100%;
            display: block;
            margin-top: 20px;
        }

        .form-group button[type="submit"]:hover {
            background-color: #ff0b16;
        }

        .error-message {
            color: #ff4d4d;
            background-color: #330000;
            border: 1px solid #ff4d4d;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .success-message {
            color: #4CAF50;
            background-color: #0a3a0a;
            border: 1px solid #4CAF50;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
        }

        .no-genres-available {
            text-align: center;
            color: #bbb;
            width: 100%;
            font-style: italic;
        }
        .no-genres-available a {
            color: #e50914;
            text-decoration: none;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            header { flex-direction: column; padding: 15px 20px; }
            nav { margin-top: 10px; margin-bottom: 10px; flex-wrap: wrap; justify-content: center; }
            nav a { margin: 5px 10px; }
            .search-bar { width: 100%; margin-bottom: 10px; }
            .search-bar form { display: flex; }
            .search-bar input { flex-grow: 1; }
            .auth { margin-left: 0; width: 100%; text-align: center; }
            .user-menu { display: block; width: 100%; }
            .user-menu .dropdown-content { left: 0; right: 0; width: 100%; }
            main { margin: 20px; padding: 15px; }
            h2 { font-size: 1.8em; }
            .genre-checkbox-item { flex-basis: 100%; } /* 1 colonne sur mobile */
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
        transform: translateY(20px); /* Commence légèrement décalé vers le bas */
        animation: fadeInSlideUp 0.6s ease-out forwards; /* Anime en 0.6 secondes */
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

    <main>
        <h2>Modifier la Vidéo</h2>

        <?php if ($general_err): ?>
            <div class="error-message"><?php echo htmlspecialchars($general_err); ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if ($video_id > 0 && $video): ?>
            <form action="edit_video.php?id=<?php echo $video_id; ?>" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Titre de la Vidéo :</label>
                    <input type="text" id="title" name="title" value="<?php echo $title; ?>" required>
                    <?php if ($title_err): ?><span class="error-message"><?php echo htmlspecialchars($title_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="description">Description :</label>
                    <textarea id="description" name="description" rows="5"><?php echo $description; ?></textarea>
                    <?php if ($description_err): ?><span class="error-message"><?php echo htmlspecialchars($description_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="video_file">Nouveau Fichier Vidéo (MP4, WebM, Ogg - Max 500MB) :</label>
                    <input type="file" id="video_file" name="video_file" accept="video/mp4,video/webm,video/ogg">
                    <div class="current-files">
                        Vidéo actuelle : <span><?php echo $current_video_filename ? htmlspecialchars($current_video_filename) : 'Non définie'; ?></span>
                    </div>
                    <?php if ($video_file_err): ?><span class="error-message"><?php echo htmlspecialchars($video_file_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="thumbnail_file">Nouvelle Miniature (Image - Max 5MB) :</label>
                    <input type="file" id="thumbnail_file" name="thumbnail_file" accept="image/jpeg,image/png,image/gif">
                    <div class="current-files">
                        Miniature actuelle :
                        <?php if ($current_thumbnail_filename): ?>
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($current_thumbnail_filename); ?>" alt="Miniature actuelle">
                            <span><?php echo htmlspecialchars($current_thumbnail_filename); ?></span>
                        <?php else: ?>
                            <span>Non définie</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($thumbnail_file_err): ?><span class="error-message"><?php echo htmlspecialchars($thumbnail_file_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Genres :</label>
                    <div class="genre-checkboxes">
                        <?php if (!empty($all_genres)): ?>
                            <?php foreach ($all_genres as $genre): ?>
                                <div class="genre-checkbox-item">
                                    <input type="checkbox" id="genre_<?php echo htmlspecialchars($genre['id']); ?>" name="genres[]" value="<?php echo htmlspecialchars($genre['id']); ?>"
                                        <?php if (in_array($genre['id'], $selected_genres)) { echo 'checked'; } ?>>
                                    <label for="genre_<?php echo htmlspecialchars($genre['id']); ?>"><?php echo htmlspecialchars($genre['name']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-genres-available">Aucun genre n'est disponible. Veuillez <a href="manage_genres.php">ajouter des genres</a> d'abord.</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($genres_err): ?><span class="error-message"><?php echo htmlspecialchars($genres_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <button type="submit">Mettre à jour la Vidéo</button>
                </div>
            </form>
        <?php elseif (!$general_err): ?>
            <p class="error-message">ID de vidéo non valide ou vidéo introuvable.</p>
        <?php endif; ?>
        <p style="text-align: center; margin-top: 20px;"><a href="manage_videos.php" style="color: #e50914; text-decoration: none;">Retour à la gestion des vidéos</a></p>
    </main>

<?php include 'footer.php' ; ?>
</body>
</html>