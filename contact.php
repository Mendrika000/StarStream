<?php
// contact.php
session_start();
require_once 'lang.php';
// Inclure les fichiers PHPMailer (ajustez le chemin si nécessaire)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/Exception.php';
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';

$name = $email = $message = "";
$name_err = $email_err = $message_err = $success_message = "";

// Traitement des données du formulaire lors de la soumission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validation des champs du formulaire
    if (empty(trim($_POST["name"]))) {
        $name_err = "Veuillez entrer votre nom.";
    } else {
        $name = trim($_POST["name"]);
    }

    if (empty(trim($_POST["email"]))) {
        $email_err = "Veuillez entrer votre adresse email.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Le format de l'email est invalide.";
    } else {
        $email = trim($_POST["email"]);
    }

    if (empty(trim($_POST["message"]))) {
        $message_err = "Veuillez entrer votre message.";
    } else {
        $message = trim($_POST["message"]);
    }

    // Vérifier les erreurs avant de traiter le message
    if (empty($name_err) && empty($email_err) && empty($message_err)) {
        
        $mail = new PHPMailer(true);

        try {
            // ===========================================
            // CONFIGURATION DU SERVEUR SMTP DE GMAIL
            // ===========================================
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'rinjaniainamendrika@gmail.com'; // 📧 Votre adresse e-mail Gmail
            $mail->Password   = 'eany kblm aize jxrs';     // 🔑 Votre mot de passe d'application
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            
            // Destinataires
            $mail->setFrom('votre_email_gmail@gmail.com', 'Contact StarStream'); // 📧 Votre adresse e-mail d'envoi
            $mail->addAddress('rinjaniainamendrika@gmail.com', 'Admin'); // 📩 Votre adresse de réception
            $mail->addReplyTo($email, $name); // Pour pouvoir répondre directement à l'utilisateur

            // Contenu de l'email
            $mail->isHTML(false);
            $mail->Subject = 'Nouveau message de contact via StarStream';
            $mail->Body    = "Nom: $name\nEmail: $email\n\nMessage:\n$message";

            $mail->send();
            $success_message = "Votre message a été envoyé avec succès !";
            // Réinitialiser les champs du formulaire après l'envoi
            $name = $email = $message = "";
            
        } catch (Exception $e) {
            $success_message = "Une erreur s'est produite lors de l'envoi du message. Erreur: {$mail->ErrorInfo}";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Contactez-nous</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="header_style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #141414;
            color: #e5e5e5;
        }
        .contact-container {
            max-width: 800px;
            margin: 40px auto;
            background-color: #1a1a1a;
            padding: 20px 40px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
            color: #e5e5e5;
        }
        
        .contact-container h1 {
            color: #e50914;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #e5e5e5;
            box-sizing: border-box;
        }

        .form-group textarea {
            height: 150px;
            resize: vertical;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 15px;
            background-color: #e50914;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1.2em;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #ff0b16;
        }

        .success-message {
            color: #28a745;
            text-align: center;
            font-weight: bold;
            margin-top: 20px;
        }

        .error-message {
            color: #dc3545;
            text-align: center;
            font-weight: bold;
            margin-top: 20px;
        }

        .contact-info {
            text-align: center;
            margin-top: 40px;
            border-top: 1px solid #333;
            padding-top: 20px;
        }
        
        .contact-info p {
            margin: 5px 0;
        }

        .contact-info a {
            color: #e50914;
            text-decoration: none;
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

        footer {
            background-color: #000;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            border-top: 1px solid #222;
            color: #b3b3b3;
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

        header {
            background-color: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(10px);
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
            position: fixed;
            top: 0;
            left: 0;
            width: calc(100% - 80px);
            z-index: 100;
            transition: all 0.3s ease;
        }

        header.scrolled {
            background-color: rgba(0, 0, 0, 0.98);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.4);
        }

        .logo {
            color: #e50914;
            font-size: 2em;
            font-weight: bold;
            text-decoration: none;
            transition: transform 0.15s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        nav a {
            color: #e5e5e5;
            text-decoration: none;
            margin: 0 15px;
            font-size: 1.1em;
            padding: 8px 16px;
            border-radius: 5px;
            transition: all 0.3s ease;
            position: relative;
        }

        nav a:hover {
            color: #b3b3b3;
            background-color: rgba(255, 255, 255, 0.1);
        }

        nav a.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 2px;
            background-color: #e50914;
            border-radius: 1px;
        }

        /* Barre de recherche */


        .search-bar input {
            padding: 8px 15px;
            border: none;
            background-color: transparent;
            color: #e5e5e5;
            flex-grow: 1;
            outline: none;
        }

        .search-bar button {
            background-color: #e50914;
            color: white;
            padding: 8px 15px;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .search-bar button:hover {
            background-color: #f40612;
        }

        /* Menu utilisateur */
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

        a{
            text-decoration:none;
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        /* Main content */
        main {
            padding-top: 100px;
            opacity: 0;
            animation: fadeIn 1s ease-out forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Container principal */
        .genres-page-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            gap: 40px;
            padding: 40px 20px;
            min-height: calc(100vh - 200px);
        }

    </style>
</head>
<body>
    <?php include 'entete.php'; ?>
    <main>
        <div class="contact-container">
            <h1><?php echo $strings['contact_title']; ?></h1>
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group <?php echo (!empty($name_err)) ? 'has-error' : ''; ?>">
                    <label for="name"><?php echo $strings['form_name_label']; ?></label>
                    <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($name); ?>">
                    <span class="help-block"><?php echo $name_err; ?></span>
                </div>
                <div class="form-group <?php echo (!empty($email_err)) ? 'has-error' : ''; ?>">
                    <label for="email"><?php echo $strings['form_email_label']; ?></label>
                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>">
                    <span class="help-block"><?php echo $email_err; ?></span>
                </div>
                <div class="form-group <?php echo (!empty($message_err)) ? 'has-error' : ''; ?>">
                    <label for="message"><?php echo $strings['form_message_label']; ?></label>
                    <textarea name="message" id="message"><?php echo htmlspecialchars($message); ?></textarea>
                    <span class="help-block"><?php echo $message_err; ?></span>
                </div>
                <div class="form-group">
                    <input type="submit" class="btn" value="Envoyer le message">
                </div>
            </form>

            <div class="contact-info">
                <p><?php echo $strings['contact_info_title']; ?></p>
                <p><?php echo $strings['contact_info_email']; ?> : <a href="mailto:rinjaniainamendrika@gmail.com">rinjaniainamendrika@gmail.com</a></p>
                <p><?php echo $strings['contact_info_phone']; ?> : +261 32 41 581 10</p>
                <p><?php echo $strings['contact_info_address']; ?> : LOT III X 355 e Bis Anosibe Ouest I</p>
            </div>
        </div>
    </main>
    <?php include 'footer.php' ; ?>
</body>
</html>