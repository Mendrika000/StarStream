<?php
// change_password.php
session_start();

// Rediriger si l'utilisateur n'est pas connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once 'config.php'; // Inclure le fichier de configuration de la base de données

$current_password_err = $new_password_err = $confirm_password_err = "";
$success_message = "";
$user_id = $_SESSION["id"]; // Récupérer l'ID de l'utilisateur depuis la session

// Récupérer le mot de passe hashé actuel de l'utilisateur depuis la base de données
$hashed_password = "";
$sql_get_password = "SELECT password FROM users WHERE id = ?";
if ($stmt_get = $conn->prepare($sql_get_password)) {
    $stmt_get->bind_param("i", $user_id);
    if ($stmt_get->execute()) {
        $stmt_get->bind_result($hashed_password);
        $stmt_get->fetch();
    }
    $stmt_get->close();
}

// Si la requête est une soumission de formulaire (méthode POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Validation du mot de passe actuel
    if (empty(trim($_POST["current_password"]))) {
        $current_password_err = "Veuillez entrer votre mot de passe actuel.";
    } elseif (!password_verify(trim($_POST["current_password"]), $hashed_password)) {
        $current_password_err = "Le mot de passe actuel est incorrect.";
    }

    // 2. Validation du nouveau mot de passe
    if (empty(trim($_POST["new_password"]))) {
        $new_password_err = "Veuillez entrer un nouveau mot de passe.";
    } elseif (strlen(trim($_POST["new_password"])) < 6) {
        $new_password_err = "Le mot de passe doit contenir au moins 6 caractères.";
    }

    // 3. Validation de la confirmation du nouveau mot de passe
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Veuillez confirmer le nouveau mot de passe.";
    } else {
        if (empty($new_password_err) && ($_POST["new_password"] != $_POST["confirm_password"])) {
            $confirm_password_err = "La confirmation du mot de passe ne correspond pas au nouveau mot de passe.";
        }
    }

    // Si aucune erreur de validation, procéder à la mise à jour
    if (empty($current_password_err) && empty($new_password_err) && empty($confirm_password_err)) {
        $new_hashed_password = password_hash(trim($_POST["new_password"]), PASSWORD_DEFAULT);

        $sql_update = "UPDATE users SET password = ? WHERE id = ?";

        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_hashed_password, $user_id);

            if ($stmt_update->execute()) {
                $success_message = "Votre mot de passe a été modifié avec succès.";
                // Potentiellement, forcer une déconnexion pour des raisons de sécurité
                // Ou simplement afficher un message et rediriger vers le profil
            } else {
                echo "Oops! Une erreur inattendue est survenue lors de la mise à jour du mot de passe.";
            }
            $stmt_update->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Changer le Mot de Passe - AnimZe</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Les styles génériques du header/footer/corps sont dans style.css ou dupliqués */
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

        .search-bar {
            display: flex;
        }
        .search-bar input {
            padding: 8px 15px;
            border-radius: 5px 0 0 5px;
            border: 1px solid #333;
            background-color: #333;
            color: #e5e5e5;
            flex-grow: 1;
        }

        .search-bar button {
            background-color: #e50914;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 0 5px 5px 0;
            cursor: pointer;
            margin-left: -1px;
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

        main {
            padding: 40px;
            max-width: 500px;
            margin: 50px auto;
            background-color: #2a2a2a;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.5);
        }
        h1 {
            font-size: 2.2em;
            margin-bottom: 25px;
            color: #e50914;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #bbb;
        }
        .form-group input[type="password"] {
            width: calc(100% - 22px); /* Prend en compte le padding et la bordure */
            padding: 10px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }
        .form-group input[type="password"]:focus {
            border-color: #e50914;
            outline: none;
        }
        .btn-submit {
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
        .btn-submit:hover {
            background-color: #c40812;
        }
        .error-message {
            color: #ff4d4d;
            font-size: 0.9em;
            margin-top: 5px;
        }
        .success-message {
            color: #4CAF50;
            font-size: 1em;
            text-align: center;
            margin-bottom: 20px;
            background-color: #333;
            padding: 10px;
            border-radius: 5px;
        }
        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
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
    </style>
<link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main>
        <h1>Changer le Mot de Passe</h1>
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="current_password">Mot de passe actuel :</label>
                <input type="password" id="current_password" name="current_password" required>
                <?php if (!empty($current_password_err)): ?>
                    <div class="error-message"><?php echo $current_password_err; ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="new_password">Nouveau mot de passe :</label>
                <input type="password" id="new_password" name="new_password" required>
                <?php if (!empty($new_password_err)): ?>
                    <div class="error-message"><?php echo $new_password_err; ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirmer le nouveau mot de passe :</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <?php if (!empty($confirm_password_err)): ?>
                    <div class="error-message"><?php echo $confirm_password_err; ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <input type="submit" class="btn-submit" value="Changer le mot de passe">
            </div>
        </form>
        <p style="text-align: center; margin-top: 20px;"><a href="profile.php" style="color: #bbb; text-decoration: none;">Retour au profil</a></p>
    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>