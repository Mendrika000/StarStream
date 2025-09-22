<?php
// manage_genres.php
session_start();
require_once 'config.php'; // Assurez-vous que ce fichier connecte bien à la base de données ($conn)

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

$genre_name = "";
$add_genre_err = "";
$delete_genre_err = "";
$genres = []; // Pour stocker les genres existants

// --- GESTION DE L'AJOUT D'UN GENRE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_genre'])) {
    $genre_name = trim($_POST['genre_name']);

    if (empty($genre_name)) {
        $add_genre_err = "Veuillez entrer un nom de genre.";
    } else {
        // Vérifier si le genre existe déjà
        $sql_check = "SELECT id FROM genres WHERE name = ?";
        if ($stmt_check = $conn->prepare($sql_check)) {
            $stmt_check->bind_param("s", $genre_name);
            $stmt_check->execute();
            $stmt_check->store_result();

            if ($stmt_check->num_rows > 0) {
                $add_genre_err = "Ce genre existe déjà.";
            } else {
                // Insérer le nouveau genre
                $sql_insert = "INSERT INTO genres (name) VALUES (?)";
                if ($stmt_insert = $conn->prepare($sql_insert)) {
                    $stmt_insert->bind_param("s", $genre_name);
                    if ($stmt_insert->execute()) {
                        // Succès, vider le champ et recharger la page pour PRG
                        $genre_name = "";
                        header("Location: manage_genres.php");
                        exit();
                    } else {
                        $add_genre_err = "Erreur lors de l'ajout du genre : " . $stmt_insert->error;
                    }
                    $stmt_insert->close();
                }
            }
            $stmt_check->close();
        }
    }
}

// --- GESTION DE LA SUPPRESSION D'UN GENRE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_genre'])) {
    $genre_id_to_delete = intval($_POST['genre_id']);

    if ($genre_id_to_delete > 0) {
        // La suppression CASCADE est gérée par la clé étrangère dans `video_genres`
        $sql_delete = "DELETE FROM genres WHERE id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $genre_id_to_delete);
            if ($stmt_delete->execute()) {
                // Succès, recharger la page pour PRG
                header("Location: manage_genres.php");
                exit();
            } else {
                $delete_genre_err = "Erreur lors de la suppression du genre : " . $stmt_delete->error;
            }
            $stmt_delete->close();
        }
    }
}

// --- RÉCUPÉRER TOUS LES GENRES EXISTANTS POUR L'AFFICHAGE ---
$sql_get_genres = "SELECT id, name FROM genres ORDER BY name ASC";
if ($stmt_get_genres = $conn->prepare($sql_get_genres)) {
    $stmt_get_genres->execute();
    $result_genres = $stmt_get_genres->get_result();
    while ($row = $result_genres->fetch_assoc()) {
        $genres[] = $row;
    }
    $stmt_get_genres->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Gérer les Genres - Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles spécifiques pour l'interface admin */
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
        }

        h1 {
            color: #e50914;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
        }

        .form-section, .list-section {
            margin-bottom: 40px;
            padding: 20px;
            background-color: #2a2a2a;
            border-radius: 8px;
            border: 1px solid #333;
        }

        .form-section h2, .list-section h2 {
            color: #e50914;
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 1.8em;
            text-align: center;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #e5e5e5;
            font-weight: bold;
        }

        .form-group input[type="text"] {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }

        .form-group button {
            background-color: #e50914;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 1em;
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

        .genres-list {
            list-style: none;
            padding: 0;
        }

        .genres-list li {
            background-color: #333;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #444;
        }

        .genres-list li span {
            color: #e5e5e5;
            font-size: 1.1em;
        }

        .genres-list .delete-button {
            background-color: #dc3545; /* Rouge pour supprimer */
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 0.9em;
        }

        .genres-list .delete-button:hover {
            background-color: #c82333;
        }
        
        .no-genres-message {
            text-align: center;
            color: #aaa;
            font-style: italic;
        }

        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
        }

        .admin-nav-links {
            text-align: center;
            margin-top: 20px;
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

        .admin-nav-links a {
            display: inline-block;
            background-color: #e50914;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            margin: 0 10px;
            transition: background-color 0.3s ease;
        }

        .admin-nav-links a:hover {
            background-color: #ff0b16;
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
        <h1>Gérer les Genres</h1>

        <div class="form-section">
            <h2>Ajouter un nouveau genre</h2>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group">
                    <label for="genre_name">Nom du genre :</label>
                    <input type="text" id="genre_name" name="genre_name" value="<?php echo htmlspecialchars($genre_name); ?>" required>
                    <?php if (!empty($add_genre_err)): ?>
                        <div class="error-message"><?php echo $add_genre_err; ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_genre">Ajouter le Genre</button>
                </div>
            </form>
        </div>

        <div class="list-section">
            <h2>Genres existants</h2>
            <?php if (!empty($genres)): ?>
                <ul class="genres-list">
                    <?php foreach ($genres as $genre): ?>
                        <li>
                            <span><?php echo htmlspecialchars($genre['name']); ?></span>
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" style="display:inline;">
                                <input type="hidden" name="genre_id" value="<?php echo htmlspecialchars($genre['id']); ?>">
                                <button type="submit" name="delete_genre" class="delete-button" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce genre ? Toutes les vidéos associées perdront cette classification.');"><i class="fas fa-trash-alt"></i></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (!empty($delete_genre_err)): ?>
                    <div class="error-message" style="text-align: center;"><?php echo $delete_genre_err; ?></div>
                <?php endif; ?>
            <?php else: ?>
                <p class="no-genres-message">Aucun genre n'a été ajouté pour le moment.</p>
            <?php endif; ?>
        </div>
        <div class="admin-nav-links">
            <a href="admin_dashboard.php">Retour au Tableau de Bord Admin</a>
        </div>

    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>