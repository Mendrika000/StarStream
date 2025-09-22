<?php
// manage_comments.php
session_start();
require_once 'config.php'; // Inclure le fichier de connexion à la base de données

// Vérifier si l'utilisateur est connecté ET s'il est admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php"); // Rediriger si non connecté ou non admin
    exit();
}

$comments = [];
$error_message = "";
$success_message = "";

// Traitement de la suppression de commentaire
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $comment_id_to_delete = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($comment_id_to_delete !== false) {
        if ($conn) {
            $sql_delete = "DELETE FROM comments WHERE id = ?";
            if ($stmt_delete = $conn->prepare($sql_delete)) {
                $stmt_delete->bind_param("i", $comment_id_to_delete);
                if ($stmt_delete->execute()) {
                    $success_message = "Le commentaire a été supprimé avec succès.";
                } else {
                    $error_message = "Erreur lors de la suppression du commentaire : " . $stmt_delete->error;
                }
                $stmt_delete->close();
            } else {
                $error_message = "Erreur de préparation de la requête de suppression : " . $conn->error;
            }
        } else {
            $error_message = "Erreur : Impossible de se connecter à la base de données.";
        }
    } else {
        $error_message = "ID de commentaire invalide pour la suppression.";
    }
}

// Récupérer tous les commentaires avec les noms d'utilisateur et titres de vidéo
if ($conn) {
    $sql_get_comments = "SELECT
                            c.id,
                            c.comment_text,
                            c.created_at,
                            u.username,
                            v.title AS video_title
                         FROM comments c
                         JOIN users u ON c.user_id = u.id
                         JOIN videos v ON c.video_id = v.id
                         ORDER BY c.created_at DESC";

    if ($result = $conn->query($sql_get_comments)) {
        while ($row = $result->fetch_assoc()) {
            $comments[] = $row;
        }
        $result->free();
    } else {
        $error_message .= ($error_message ? "<br>" : "") . "Erreur lors de la récupération des commentaires : " . $conn->error;
    }
    // Ne fermez pas la connexion ici, elle pourrait être nécessaire pour d'autres opérations si vous ajoutez plus de logique.
    // Laissez-la se fermer à la fin du script ou dans config.php si c'est une connexion persistante.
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
    <title>Gérer les Commentaires Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles communs (Header, Footer, etc. - à idéalement déplacer dans style.css) */
        body { font-family: Arial, sans-serif; margin: 0; background-color: #141414; color: #e5e5e5; line-height: 1.6; }
        
        footer { background-color: #000; text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #222; color: #b3b3b3; }

        /* Styles spécifiques à manage_comments.php */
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

        .comment-text-cell {
            max-width: 400px; /* Limite la largeur du texte du commentaire */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap; /* Empêche le retour à la ligne */
        }
        .comment-text-cell:hover {
            white-space: normal; /* Permet le retour à la ligne au survol */
            overflow: visible;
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
            table td:nth-of-type(2):before { content: "Auteur"; }
            table td:nth-of-type(3):before { content: "Vidéo"; }
            table td:nth-of-type(4):before { content: "Commentaire"; }
            table td:nth-of-type(5):before { content: "Date"; }
            table td:nth-of-type(6):before { content: "Actions"; }
            table td:last-child { border-bottom: 0; }
            .action-links { text-align: right; }
            .action-links a { width: auto; margin-left: 5px; margin-top: 5px; }
            .comment-text-cell {
                white-space: normal; /* Permet le retour à la ligne sur mobile */
                max-width: none;
                text-overflow: clip;
            }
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
</head>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main>
        <h2>Gérer les Commentaires</h2>

        <?php if ($success_message): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="admin-nav-links">
            <a href="admin_dashboard.php">Retour au Tableau de Bord Admin</a>
        </div>

        <?php if (!empty($comments)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Auteur</th>
                        <th>Vidéo</th>
                        <th>Commentaire</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $comment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($comment['id']); ?></td>
                            <td><?php echo htmlspecialchars($comment['username']); ?></td>
                            <td><?php echo htmlspecialchars($comment['video_title']); ?></td>
                            <td class="comment-text-cell" title="<?php echo htmlspecialchars($comment['comment_text']); ?>">
                                <?php echo htmlspecialchars($comment['comment_text']); ?>
                            </td>
                            <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($comment['created_at']))); ?></td>
                            <td class="action-links">
                                <a href="manage_comment.php?action=delete&id=<?php echo htmlspecialchars($comment['id']); ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?');"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-data-message">Aucun commentaire n'a été posté pour le moment.</p>
        <?php endif; ?>
    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>