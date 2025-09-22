<?php
// manage_users.php
session_start();
require_once 'config.php'; // Inclure le fichier de connexion à la base de données

// Vérifier si l'utilisateur est connecté ET s'il est admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

$users = [];
$error_message = "";
$success_message = "";

// Traitement de la suppression de l'utilisateur
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $user_id_to_delete = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    // Empêcher l'admin de supprimer son propre compte (sécurité basique)
    if ($user_id_to_delete === $_SESSION['id']) {
        $error_message = "Vous ne pouvez pas supprimer votre propre compte administrateur.";
    } elseif ($user_id_to_delete !== false && $user_id_to_delete > 0) {
        if ($conn) {
            // Début de la transaction pour garantir l'intégrité des données
            $conn->begin_transaction();
            try {
                // 1. Supprimer les réactions de l'utilisateur
                $sql_delete_reactions = "DELETE FROM reactions WHERE user_id = ?";
                $stmt_reactions = $conn->prepare($sql_delete_reactions);
                $stmt_reactions->bind_param("i", $user_id_to_delete);
                $stmt_reactions->execute();
                $stmt_reactions->close();

                // 2. Supprimer les commentaires de l'utilisateur
                $sql_delete_comments = "DELETE FROM comments WHERE user_id = ?";
                $stmt_comments = $conn->prepare($sql_delete_comments);
                $stmt_comments->bind_param("i", $user_id_to_delete);
                $stmt_comments->execute();
                $stmt_comments->close();

                // 3. Supprimer l'historique de visionnage de l'utilisateur
                $sql_delete_history = "DELETE FROM user_history WHERE user_id = ?";
                $stmt_history = $conn->prepare($sql_delete_history);
                $stmt_history->bind_param("i", $user_id_to_delete);
                $stmt_history->execute();
                $stmt_history->close();

                // 4. Supprimer les favoris de l'utilisateur
                $sql_delete_favorites = "DELETE FROM user_favorites WHERE user_id = ?";
                $stmt_favorites = $conn->prepare($sql_delete_favorites);
                $stmt_favorites->bind_param("i", $user_id_to_delete);
                $stmt_favorites->execute();
                $stmt_favorites->close();

                // 5. Supprimer l'utilisateur lui-même (APRÈS toutes les dépendances)
                $sql_delete_user = "DELETE FROM users WHERE id = ?";
                $stmt_user = $conn->prepare($sql_delete_user);
                $stmt_user->bind_param("i", $user_id_to_delete);
                if ($stmt_user->execute()) {
                    $success_message = "Le compte utilisateur et toutes ses données associées ont été supprimés avec succès.";
                    $conn->commit(); // Confirmer la transaction
                } else {
                    throw new Exception("Erreur lors de la suppression de l'utilisateur : " . $stmt_user->error);
                }
                $stmt_user->close();

            } catch (Exception $e) {
                $conn->rollback(); // Annuler la transaction en cas d'erreur
                $error_message = "Erreur lors de la suppression du compte utilisateur : " . $e->getMessage();
            }
        } else {
            $error_message = "Erreur : Impossible de se connecter à la base de données.";
        }
    } else {
        $error_message = "ID utilisateur invalide pour la suppression.";
    }
}

// Récupérer tous les utilisateurs
if ($conn) {
    $sql_get_users = "SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC";

    if ($result = $conn->query($sql_get_users)) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $result->free();
    } else {
        $error_message .= ($error_message ? "<br>" : "") . "Erreur lors de la récupération des utilisateurs : " . $conn->error;
    }
} else {
    $error_message .= ($error_message ? "<br>" : "") . "Erreur : Impossible de se connecter à la base de données.";
}

// Fermer la connexion à la base de données à la fin du script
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
    <title>Gérer les Utilisateurs - Admin</title>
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

        /* Styles spécifiques à manage_users.php */
        main {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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
            table, thead, tbody, th, td, tr { display: block; }
            table thead tr { position: absolute; top: -9999px; left: -9999px; }
            table tr { border: 1px solid #333; margin-bottom: 15px; border-radius: 8px; overflow: hidden; }
            table td { border: none; border-bottom: 1px solid #333; position: relative; padding-left: 50%; text-align: right; }
            table td:before { position: absolute; top: 6px; left: 6px; width: 45%; padding-right: 10px; white-space: nowrap; text-align: left; font-weight: bold; color: #e50914; }
            table td:nth-of-type(1):before { content: "ID"; }
            table td:nth-of-type(2):before { content: "Nom d'utilisateur"; }
            table td:nth-of-type(3):before { content: "Email"; }
            table td:nth-of-type(4):before { content: "Rôle"; }
            table td:nth-of-type(5):before { content: "Date d'inscription"; }
            table td:nth-of-type(6):before { content: "Actions"; }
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
        <h2>Gérer les Utilisateurs</h2>

        <?php if ($success_message): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="admin-nav-links">
            <a href="admin_dashboard.php">Retour au Tableau de Bord Admin</a>
        </div>

        <?php if (!empty($users)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom d'utilisateur</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Date d'inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($user['created_at']))); ?></td>
                            <td class="action-links">
                                <?php if ($user['id'] != $_SESSION['id']): // Empêche l'admin de supprimer son propre compte ?>
                                    <a href="manage_users.php?action=delete&id=<?php echo htmlspecialchars($user['id']); ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce compte utilisateur et toutes ses données associées (commentaires, favoris, historique, réactions) ? Cette action est irréversible.');"><i class="fas fa-trash-alt"></i></a>
                                <?php else: ?>
                                    <span style="color: #888;">(Votre compte)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-data-message">Aucun utilisateur n'est enregistré pour le moment.</p>
        <?php endif; ?>
    </main>

<?php include 'footer.php' ; ?>
</body>
</html>