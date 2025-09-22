<?php
// edit_profile.php
session_start();

// Rediriger si l'utilisateur n'est pas connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once 'config.php'; // Inclure le fichier de configuration de la base de données

$username_err = $email_err = "";
$success_message = "";
$user_id = $_SESSION["id"]; // Récupérer l'ID de l'utilisateur depuis la session
$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = htmlspecialchars($_SESSION["username"]);
$userRole = htmlspecialchars($_SESSION["role"]);

// Récupérer les informations actuelles de l'utilisateur depuis la base de données
// C'est important pour pré-remplir le formulaire et pour des vérifications
$current_username = $_SESSION["username"]; // On utilise celle de la session pour l'affichage initial
$current_email = isset($_SESSION["email"]) ? $_SESSION["email"] : "";

// Si la requête est une soumission de formulaire (méthode POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Validation du nouveau nom d'utilisateur
    if (empty(trim($_POST["username"]))) {
        $username_err = "Veuillez entrer un nom d'utilisateur.";
    } elseif (strlen(trim($_POST["username"])) < 3) {
        $username_err = "Le nom d'utilisateur doit contenir au moins 3 caractères.";
    } else {
        // Vérifier si le nouveau nom d'utilisateur est déjà pris par un autre utilisateur
        $new_username = trim($_POST["username"]);
        if ($new_username !== $current_username) { // Vérifier seulement si le nom d'utilisateur a changé
            $sql = "SELECT id FROM users WHERE username = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("s", $param_username);
                $param_username = $new_username;
                if ($stmt->execute()) {
                    $stmt->store_result();
                    if ($stmt->num_rows == 1) {
                        $username_err = "Ce nom d'utilisateur est déjà pris.";
                    }
                } else {
                    echo "Oops! Une erreur inattendue est survenue.";
                }
                $stmt->close();
            }
        }
    }

    // 2. Validation de la nouvelle adresse email (si vous la gérez)
    if (empty(trim($_POST["email"]))) {
        $email_err = "Veuillez entrer une adresse email.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Format d'adresse email invalide.";
    } else {
        // Vérifier si la nouvelle adresse email est déjà prise par un autre utilisateur
        $new_email = trim($_POST["email"]);
        if ($new_email !== $current_email) { // Vérifier seulement si l'email a changé
            $sql = "SELECT id FROM users WHERE email = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("s", $param_email);
                $param_email = $new_email;
                if ($stmt->execute()) {
                    $stmt->store_result();
                    if ($stmt->num_rows == 1) {
                        $email_err = "Cette adresse email est déjà utilisée.";
                    }
                } else {
                    echo "Oops! Une erreur inattendue est survenue.";
                }
                $stmt->close();
            }
        }
    }

    // Si aucune erreur de validation, procéder à la mise à jour
    if (empty($username_err) && empty($email_err)) {
        $sql = "UPDATE users SET username = ?, email = ? WHERE id = ?";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ssi", $param_username, $param_email, $param_id);

            $param_username = $new_username;
            $param_email = $new_email;
            $param_id = $user_id;

            if ($stmt->execute()) {
                // Mettre à jour les variables de session après la réussite
                $_SESSION["username"] = $new_username;
                $_SESSION["email"] = $new_email;
                $success_message = "Votre profil a été mis à jour avec succès.";
                $current_username = $new_username; // Mettre à jour pour l'affichage du formulaire
                $current_email = $new_email; // Mettre à jour pour l'affichage du formulaire
            } else {
                echo "Oops! Une erreur inattendue est survenue lors de la mise à jour.";
            }
            $stmt->close();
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
    <title>Modifier le Profil</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Styles génériques du header/footer/corps sont déjà dans style.css ou dupliqués ici */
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
        .form-group input[type="text"],
        .form-group input[type="email"] {
            width: calc(100% - 22px); /* Prend en compte le padding et la bordure */
            padding: 10px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus {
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
        <h1>Modifier le Profil</h1>
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="username">Nom d'utilisateur :</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($current_username); ?>" required>
                <?php if (!empty($username_err)): ?>
                    <div class="error-message"><?php echo $username_err; ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="email">Adresse E-mail :</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($current_email); ?>" required>
                <?php if (!empty($email_err)): ?>
                    <div class="error-message"><?php echo $email_err; ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <input type="submit" class="btn-submit" value="Enregistrer les modifications">
            </div>
        </form>
        <p style="text-align: center; margin-top: 20px;"><a href="profile.php" style="color: #bbb; text-decoration: none;">Retour au profil</a></p>
    </main>

<?php include 'footer.php' ; ?>
</body>
</html>