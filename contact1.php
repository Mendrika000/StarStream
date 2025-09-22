<?php
// contact.php
session_start();
require_once 'config.php'; // Inclure votre fichier de connexion à la base de données ou de configuration si vous en avez besoin ici

$name = $email = $message = "";
$name_err = $email_err = $message_err = $success_message = "";

// Traitement des données du formulaire lors de la soumission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Valider le nom
    if (empty(trim($_POST["name"]))) {
        $name_err = "Veuillez entrer votre nom.";
    } else {
        $name = trim($_POST["name"]);
    }

    // Valider l'email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Veuillez entrer votre adresse email.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Le format de l'email est invalide.";
    } else {
        $email = trim($_POST["email"]);
    }

    // Valider le message
    if (empty(trim($_POST["message"]))) {
        $message_err = "Veuillez entrer votre message.";
    } else {
        $message = trim($_POST["message"]);
    }

    // Vérifier les erreurs avant de traiter le message
    if (empty($name_err) && empty($email_err) && empty($message_err)) {
        // Ici, vous traitriez l'envoi de l'e-mail ou l'enregistrement dans une base de données.
        // Pour cet exemple, nous allons juste définir un message de succès.
        // *** IMPORTANT : Pour envoyer un e-mail réel, vous auriez besoin de configurer PHP
        //                 ou utiliser une bibliothèque (ex: PHPMailer). ***

        $to = "rinjaniainamendrika@gmail.com"; // Remplacez par votre adresse email de destination
        $subject = "Nouveau message de contact de StarStream";
        $headers = "From: " . $email . "\r\n";
        $headers .= "Reply-To: " . $email . "\r\n";
        $headers .= "Content-type: text/plain; charset=UTF-8\r\n";

        $email_body = "Nom: " . $name . "\n";
        $email_body .= "Email: " . $email . "\n\n";
        $email_body .= "Message:\n" . $message;

        // Exemple d'envoi d'e-mail (décommenter et configurer si votre serveur supporte mail())
        /*
        if (mail($to, $subject, $email_body, $headers)) {
            $success_message = "Votre message a été envoyé avec succès ! Nous vous répondrons bientôt.";
            // Réinitialiser les champs du formulaire après l'envoi
            $name = $email = $message = "";
        } else {
            $message_err = "Désolé, une erreur est survenue lors de l'envoi de votre message. Veuillez réessayer plus tard.";
        }
        */

        // Pour l'exemple sans envoi réel:
        $success_message = "Votre message a été reçu !";
        $name = $email = $message = ""; // Réinitialiser les champs

    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Contact - StarStream</title>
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
            max-width: 700px;
            margin: 20px auto;
            background-color: #2a2a2a;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.5);
            text-align: center;
        }
        h1 {
            font-size: 2.5em;
            margin-bottom: 30px;
            color: #e50914;
            border-bottom: 2px solid #e50914;
            padding-bottom: 10px;
            display: inline-block;
        }
        .profile-info {
            font-size: 1.2em;
            line-height: 1.8;
            margin-top: 30px;
            text-align: left;
            padding-left: 20px;
        }
        .profile-info p {
            margin-bottom: 15px;
        }
        .profile-info strong {
            color: #e50914;
            display: inline-block;
            width: 150px;
        }
        .profile-actions {
            margin-top: 40px;
        }
        .profile-actions a {
            background-color: #e50914;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-size: 1.1em;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s ease;
            margin: 0 10px;
            display: inline-block;
        }
        .profile-actions a:hover {
            background-color: #c40812;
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

        /* New styles for profile picture */
        .profile-picture-container {
            margin-bottom: 30px;
            text-align: center;
        }

        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e50914;
            display: block;
            margin: 0 auto 15px auto;
        }

        .upload-form {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .upload-form input[type="file"] {
            margin-bottom: 10px;
            padding: 8px;
            background-color: #333;
            color: #e5e5e5;
            border: 1px solid #555;
            border-radius: 5px;
            cursor: pointer;
        }

        .upload-form button {
            background-color: #e50914;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 1em;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .upload-form button:hover {
            background-color: #c40812;
        }
    </style>
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    <style>
        /* Styles spécifiques pour cette page */
        main {
            padding: 60px;
            max-width: 600px;
            margin: 20px auto;
            background-color: #2a2a2a;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.5);
            text-align: center;
        }
        h1 {
            font-size: 2.5em;
            margin-bottom: 30px;
            color: #e50914;
            border-bottom: 2px solid #e50914;
            padding-bottom: 10px;
            display: inline-block;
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
        .form-group input[type="email"],
        .form-group textarea {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid #555;
            border-radius: 5px;
            background-color: #333;
            color: #e5e5e5;
            font-size: 1em;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus,
        .form-group textarea:focus {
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
        .help-block {
            color: #ff6b6b;
            font-size: 0.85em;
            margin-top: 5px;
            display: block;
        }
        .has-error input, .has-error textarea {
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
        .contact-info {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #333;
            color: #b3b3b3;
            text-align: center;
        }
        .contact-info p {
            margin-bottom: 10px;
        }
        .contact-info a {
            color: #e50914;
            text-decoration: none;
        }
        .contact-info a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include 'entete.php'; // Incluez votre en-tête commun ?>

    <main>
        <h1>Contactez-nous</h1>
        <p>Avez-vous une question, une suggestion ou besoin d'aide ? N'hésitez pas à nous envoyer un message.</p>

        <?php
        if (!empty($success_message)) {
            echo '<div class="success-message">' . $success_message . '</div>';
        }
        ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group <?php echo (!empty($name_err)) ? 'has-error' : ''; ?>">
                <label for="name">Votre Nom</label>
                <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($name); ?>">
                <span class="help-block"><?php echo $name_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($email_err)) ? 'has-error' : ''; ?>">
                <label for="email">Votre Email</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>">
                <span class="help-block"><?php echo $email_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($message_err)) ? 'has-error' : ''; ?>">
                <label for="message">Votre Message</label>
                <textarea name="message" id="message"><?php echo htmlspecialchars($message); ?></textarea>
                <span class="help-block"><?php echo $message_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn" value="Envoyer le message">
            </div>
        </form>

        <div class="contact-info">
            <p>Vous pouvez aussi nous joindre directement :</p>
            <p>Email : <a href="mailto:rinjaniainamendrika@gmail.com">rinjaniainamendrika@gmail.com</a></p>
            <p>Téléphone : +261 32 41 581 10</p>
            <p>Adresse : LOT III X 355 e Bis Anosibe Ouest I</p>
        </div>
    </main>

    <footer>
    <p>&copy; 2025 StarStream. Tous droits réservés.</p>
    </footer>
</body>
</html>