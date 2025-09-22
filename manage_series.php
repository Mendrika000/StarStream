<?php
// manage_series.php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté ET s'il est admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php");
    exit();
}

$series_list = [];
$name = $description = "";
$name_err = $description_err = "";
$general_err = "";
$success_message = "";
$edit_mode = false;
$edit_series_id = 0;

// ====================================================================
// TRAITEMENT DE L'AJOUT/MODIFICATION DE SÉRIE
// ====================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_series'])) {
    // Valider le nom de la série
    if (empty(trim($_POST["name"]))) {
        $name_err = "Veuillez entrer un nom pour la série.";
    } else {
        $name = trim($_POST["name"]);
        // Vérifier si le nom existe déjà (sauf si c'est la série actuelle en mode édition)
        $sql_check_name = "SELECT id FROM series WHERE name = ?";
        if (isset($_POST['series_id']) && $_POST['series_id'] > 0) { // Mode édition
            $sql_check_name .= " AND id != ?";
        }
        if ($stmt_check = $conn->prepare($sql_check_name)) {
            if (isset($_POST['series_id']) && $_POST['series_id'] > 0) {
                $stmt_check->bind_param("si", $name, $_POST['series_id']);
            } else {
                $stmt_check->bind_param("s", $name);
            }
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $name_err = "Ce nom de série existe déjà.";
            }
            $stmt_check->close();
        } else {
            $general_err = "Erreur de préparation de la vérification du nom : " . $conn->error;
        }
    }

    // Valider la description (peut être vide)
    $description = trim($_POST["description"]);

    // Si aucune erreur de validation
    if (empty($name_err) && empty($description_err) && empty($general_err)) {
        if (isset($_POST['series_id']) && $_POST['series_id'] > 0) {
            // Mode édition
            $edit_series_id = intval($_POST['series_id']);
            $sql_update = "UPDATE series SET name = ?, description = ? WHERE id = ?";
            if ($stmt = $conn->prepare($sql_update)) {
                $stmt->bind_param("ssi", $name, $description, $edit_series_id);
                if ($stmt->execute()) {
                    $success_message = "Série mise à jour avec succès !";
                    // Réinitialiser le formulaire après succès
                    $name = $description = "";
                    $edit_mode = false;
                    $edit_series_id = 0;
                } else {
                    $general_err = "Erreur lors de la mise à jour de la série : " . $stmt->error;
                }
                $stmt->close();
            } else {
                $general_err = "Erreur de préparation de la mise à jour : " . $conn->error;
            }
        } else {
            // Mode ajout
            $sql_insert = "INSERT INTO series (name, description) VALUES (?, ?)";
            if ($stmt = $conn->prepare($sql_insert)) {
                $stmt->bind_param("ss", $name, $description);
                if ($stmt->execute()) {
                    $success_message = "Série ajoutée avec succès !";
                    // Réinitialiser le formulaire après succès
                    $name = $description = "";
                } else {
                    $general_err = "Erreur lors de l'ajout de la série : " . $stmt->error;
                }
                $stmt->close();
            } else {
                $general_err = "Erreur de préparation de l'ajout : " . $conn->error;
            }
        }
    }
}

// ====================================================================
// TRAITEMENT DE LA SUPPRESSION DE SÉRIE
// ====================================================================
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $series_id_to_delete = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($series_id_to_delete !== false) {
        if ($conn) {
            // Puisque nous avons ON DELETE SET NULL sur fk_series,
            // les videos associées verront leur series_id mis à NULL.
            $sql_delete = "DELETE FROM series WHERE id = ?";
            if ($stmt_delete = $conn->prepare($sql_delete)) {
                $stmt_delete->bind_param("i", $series_id_to_delete);
                if ($stmt_delete->execute()) {
                    $success_message = "La série a été supprimée avec succès. Les vidéos associées ne sont plus rattachées à cette série.";
                } else {
                    $general_err = "Erreur lors de la suppression de la série : " . $stmt_delete->error;
                }
                $stmt_delete->close();
            } else {
                $general_err = "Erreur de préparation de la requête de suppression : " . $conn->error;
            }
        } else {
            $general_err = "Erreur : Impossible de se connecter à la base de données.";
        }
    } else {
        $general_err = "ID de série invalide pour la suppression.";
    }
}

// ====================================================================
// TRAITEMENT DU MODE ÉDITION (lorsque l'admin clique sur "Modifier")
// ====================================================================
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_series_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($edit_series_id !== false) {
        $sql_get_series = "SELECT id, name, description FROM series WHERE id = ?";
        if ($stmt_get = $conn->prepare($sql_get_series)) {
            $stmt_get->bind_param("i", $edit_series_id);
            $stmt_get->execute();
            $result_get = $stmt_get->get_result();
            if ($result_get->num_rows == 1) {
                $series_data = $result_get->fetch_assoc();
                $name = htmlspecialchars($series_data['name']);
                $description = htmlspecialchars($series_data['description']);
                $edit_mode = true;
            } else {
                $general_err = "Série non trouvée pour l'édition.";
                $edit_series_id = 0;
            }
            $stmt_get->close();
        } else {
            $general_err = "Erreur de préparation de la récupération de la série à éditer : " . $conn->error;
        }
    } else {
        $general_err = "ID de série invalide pour l'édition.";
    }
}

// ====================================================================
// RÉCUPÉRATION DE LA LISTE DES SÉRIES EXISTANTES
// ====================================================================
if ($conn) {
    $sql_get_all_series = "SELECT id, name, description, created_at FROM series ORDER BY name ASC";
    if ($result = $conn->query($sql_get_all_series)) {
        while ($row = $result->fetch_assoc()) {
            $series_list[] = $row;
        }
        $result->free();
    } else {
        $general_err .= ($general_err ? "<br>" : "") . "Erreur lors de la récupération des séries : " . $conn->error;
    }
} else {
    $general_err .= ($general_err ? "<br>" : "") . "Erreur : Impossible de se connecter à la base de données.";
}

// Fermer la connexion à la base de données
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
    <title>Gérer les Séries Admin</title>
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

        /* Styles spécifiques à manage_series.php */
        main {
            max-width: 1000px;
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

        .message.success {
            background-color: #28a745;
            color: white;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        .message.error {
            background-color: #dc3545;
            color: white;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        /* Formulaire d'ajout/édition */
        .form-container {
            background-color: #2a2a2a;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #444;
        }

        .form-container h3 {
            color: #e50914;
            margin-top: 0;
            margin-bottom: 20px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 15px;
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
            min-height: 80px;
            resize: vertical;
        }

        .form-group button[type="submit"] {
            background-color: #e50914;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.3s ease;
            width: 100%;
        }
        .form-group button[type="submit"]:hover {
            background-color: #ff0b16;
        }

        .cancel-btn {
            background-color: #555;
            margin-top: 10px;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.3s ease;
            width: 100%;
            display: block; /* S'assurer qu'il prend toute la largeur */
            text-align: center; /* Centrer le texte */
            text-decoration: none; /* Pour si c'est un lien */
        }
        .cancel-btn:hover {
            background-color: #666;
        }

        /* Tableau de la liste des séries */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th, table td {
            padding: 12px 15px;
            border: 1px solid #333;
            text-align: left;
            color: #e5e5e5;
        }

        table th {
            background-color: #333;
            color: #e50914;
            font-weight: bold;
        }

        table tr:nth-child(even) {
            background-color: #222;
        }

        table tr:hover {
            background-color: #2a2a2a;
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

        .action-links a {
            display: inline-block;
            padding: 6px 12px;
            margin-right: 5px;
            border-radius: 5px;
            text-decoration: none;
            color: white;
            font-size: 0.9em;
            transition: background-color 0.3s ease;
        }

        .action-links .edit-btn {
            background-color: #007bff; /* Bleu */
        }
        .action-links .edit-btn:hover {
            background-color: #0056b3;
        }

        .action-links .delete-btn {
            background-color: #dc3545; /* Rouge */
        }
        .action-links .delete-btn:hover {
            background-color: #c82333;
        }

        .no-data-message {
            text-align: center;
            padding: 30px;
            font-size: 1.1em;
            color: #bbb;
        }

        .admin-nav-links {
            text-align: center;
            margin-top: 20px;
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

        /* Responsive adjustments */
        @media (max-width: 768px) {
            
            main { margin: 20px; padding: 15px; }
            h2 { font-size: 1.8em; }
            .form-container { padding: 15px; }
            table, thead, tbody, th, td, tr { display: block; }
            table thead tr { position: absolute; top: -9999px; left: -9999px; }
            table tr { border: 1px solid #333; margin-bottom: 15px; border-radius: 8px; overflow: hidden; }
            table td { border: none; border-bottom: 1px solid #333; position: relative; padding-left: 50%; text-align: right; }
            table td:before { position: absolute; top: 6px; left: 6px; width: 45%; padding-right: 10px; white-space: nowrap; text-align: left; font-weight: bold; color: #e50914; }
            table td:nth-of-type(1):before { content: "ID"; }
            table td:nth-of-type(2):before { content: "Nom"; }
            table td:nth-of-type(3):before { content: "Description"; }
            table td:nth-of-type(4):before { content: "Date Création"; }
            table td:nth-of-type(5):before { content: "Actions"; }
            table td:last-child { border-bottom: 0; }
            .action-links { text-align: right; }
            .action-links a { width: auto; margin-left: 5px; margin-top: 5px; }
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

    <main>
        <h2>Gérer les Séries</h2>

        <?php if ($success_message): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if ($general_err): ?>
            <div class="message error"><?php echo htmlspecialchars($general_err); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h3><?php echo $edit_mode ? 'Modifier une Série Existante' : 'Ajouter une Nouvelle Série'; ?></h3>
            <form action="manage_series.php" method="post">
                <input type="hidden" name="series_id" value="<?php echo htmlspecialchars($edit_series_id); ?>">

                <div class="form-group">
                    <label for="name">Nom de la Série :</label>
                    <input type="text" id="name" name="name" value="<?php echo $name; ?>" required>
                    <?php if ($name_err): ?><span class="message error" style="display: block; margin-top: 5px;"><?php echo htmlspecialchars($name_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="description">Description :</label>
                    <textarea id="description" name="description" rows="3"><?php echo $description; ?></textarea>
                    <?php if ($description_err): ?><span class="message error" style="display: block; margin-top: 5px;"><?php echo htmlspecialchars($description_err); ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <button type="submit" name="submit_series"><?php echo $edit_mode ? 'Mettre à jour la Série' : 'Ajouter la Série'; ?></button>
                </div>
                <?php if ($edit_mode): ?>
                    <div class="form-group">
                        <a href="manage_series.php" class="cancel-btn">Annuler l'édition</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-nav-links">
            <a href="admin_dashboard.php">Retour au Tableau de Bord Admin</a>
        </div>

        <?php if (!empty($series_list)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Date de Création</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($series_list as $series): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($series['id']); ?></td>
                            <td><?php echo htmlspecialchars($series['name']); ?></td>
                            <td><?php echo htmlspecialchars(mb_strimwidth($series['description'], 0, 100, "...")); ?></td>
                            <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($series['created_at']))); ?></td>
                            <td class="action-links">
                                <a href="manage_series.php?action=edit&id=<?php echo htmlspecialchars($series['id']); ?>" class="edit-btn"><i class="fas fa-edit"></i></a>
                                <a href="manage_series.php?action=delete&id=<?php echo htmlspecialchars($series['id']); ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette série ? Toutes les vidéos associées ne seront plus rattachées à une série.');"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-data-message">Aucune série n'a été créée pour le moment.</p>
        <?php endif; ?>
    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>