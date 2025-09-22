<?php
// login.php
session_start();

// Vérifier si l'utilisateur est déjà connecté, si oui, le rediriger vers la page d'accueil
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php"); // Ou une page de tableau de bord utilisateur
    exit;
}

require_once 'config.php'; // Inclure le fichier de connexion à la base de données

$username = $password = "";
$username_err = $password_err = $login_err = "";

// Afficher un message de succès après l'inscription (s'il existe)
if (isset($_SESSION['success_message'])) {
    $login_err = "<div class='success-message'>" . $_SESSION['success_message'] . "</div>";
    unset($_SESSION['success_message']); // Supprimer le message après l'affichage
}

// Traitement des données du formulaire lors de la soumission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Valider le nom d'utilisateur ou l'email
    if (empty(trim($_POST["username_or_email"]))) {
        $username_err = "Veuillez entrer votre nom d'utilisateur ou email.";
    } else {
        $username = trim($_POST["username_or_email"]);
    }

    // Valider le mot de passe
    if (empty(trim($_POST["password"]))) {
        $password_err = "Veuillez entrer votre mot de passe.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Vérifier les identifiants
    if (empty($username_err) && empty($password_err)) {
        // Préparer une instruction SELECT
        $sql = "SELECT id, username, email, password, role FROM users WHERE username = ? OR email = ?";

        if ($stmt = $conn->prepare($sql)) {
            // Lier les variables à l'instruction préparée en tant que paramètres
            $stmt->bind_param("ss", $param_username, $param_email);

            // Définir les paramètres
            $param_username = $username;
            $param_email = $username; // Permet de chercher par username ou email

            // Tenter d'exécuter l'instruction préparée
            if ($stmt->execute()) {
                // Stocker le résultat
                $stmt->store_result();

                // Vérifier si le nom d'utilisateur/email existe, si oui, vérifier le mot de passe
                if ($stmt->num_rows == 1) {
                    // Lier les variables de résultat
                    $stmt->bind_result($id, $username, $email, $hashed_password, $role);
                    if ($stmt->fetch()) {
                        if (password_verify($password, $hashed_password)) {
                            // Mot de passe correct, démarrer une nouvelle session
                            session_start(); // S'assurer que la session est démarrée avant de définir les variables

                            // Stocker les données dans les variables de session
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id; // Stocke l'ID de l'utilisateur pour les commentaires
                            $_SESSION["username"] = $username;
                            $_SESSION["role"] = $role;
                            $_SESSION["email"] = $email;

                            // ******************************************************
                            // NOUVEAUTÉ : Réinitialiser la liste de lecture de la session
                            unset($_SESSION['playlist']); // Supprime la liste de lecture existante
                            $_SESSION['playlist'] = []; // Réinitialise la liste de lecture à un tableau vide
                            // ******************************************************

                            // Rediriger l'utilisateur vers la page d'accueil
                            header("location: index.php");
                        } else {
                            // Mot de passe non valide
                            $login_err = "Nom d'utilisateur/Email ou mot de passe incorrect.";
                        }
                    }
                } else {
                    // Nom d'utilisateur/Email n'existe pas
                    $login_err = "Nom d'utilisateur/Email ou mot de passe incorrect.";
                }
            } else {
                echo "Oups ! Quelque chose a mal tourné. Veuillez réessayer plus tard.";
            }

            // Fermer l'instruction
            $stmt->close();
        }
    }

    // Fermer la connexion
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Connexion - StarStream</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #1a1a1a;
            color: #e5e5e5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-container {
            background-color: #2a2a2a;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .login-container h2 {
            color: #e50914;
            margin-bottom: 30px;
            font-size: 2em;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #b3b3b3;
            font-size: 0.9em;
        }
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="password"]:focus {
            border-color: #e50914;
            outline: none;
        }
        .btn {
            background-color: #e50914;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            transition: background-color 0.3s ease;
            width: 100%;
        }
        .btn:hover {
            background-color: #ff0b16;
        }
        p {
            margin-top: 20px;
            color: #b3b3b3;
        }
        p a {
            color: #e50914;
            text-decoration: none;
        }
        p a:hover {
            text-decoration: underline;
        }
        .help-block {
            color: #ff6b6b;
            font-size: 0.85em;
            margin-top: 5px;
            display: block;
        }
        .has-error input {
            border-color: #ff6b6b;
        }
        .error-message {
            color: #ff6b6b;
            margin-bottom: 15px;
        }
        .success-message {
            color: #4CAF50; /* Vert pour le succès */
            margin-bottom: 15px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Connexion</h2>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <?php
            if(!empty($login_err)){
                echo '<div class=\"error-message\">' . $login_err . '</div>';
            }
            ?>
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Nom d'utilisateur ou Email</label>
                <input type="text" name="username_or_email" value="<?php echo $username; ?>">
                <span class="help-block"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Mot de passe</label>
                <input type="password" name="password">
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn" value="Se connecter">
            </div>
            <p>Vous n'avez pas de compte ? <a href="register.php">Inscrivez-vous maintenant</a>.</p>
        </form>
    </div>
</body>
</html>