<?php
// about.php
session_start();
require_once 'lang.php';
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title><?php echo $strings['about_title']; ?> - StarStream</title>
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
        /* Styles spécifiques pour cette page si vous le souhaitez */
        main {
            padding: 60px;
            max-width: 800px;
            margin: 20px auto;
            background-color: #2a2a2a;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.5);
            text-align: left;
        }
        h1 {
            font-size: 2.5em;
            margin-bottom: 30px;
            margin-left: 200px;
            color: #e50914;
            border-bottom: 2px solid #e50914;
            padding-bottom: 10px;
            display: inline-block;
        }
        p {
            font-size: 1.1em;
            line-height: 1.6;
            margin-bottom: 20px;
            color: #e5e5e5;
        }
        ul {
            list-style-type: disc;
            margin-left: 20px;
            margin-bottom: 20px;
            color: #e5e5e5;
        }
        ul li {
            margin-bottom: 10px;
        }
        a {
            color: #e50914;
            text-decoration: none;
        }
        a:hover {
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
    <?php include 'entete.php'; // Incluez votre en-tête commun si vous en avez un ?>

    <main>
        <h1><?php echo $strings['about_title']; ?></h1>
        <p><?php echo $strings['intro_paragraph']; ?></p>

        <p><?php echo $strings['mission_paragraph']; ?></p>

        <h2><?php echo $strings['our_vision_title']; ?></h2>
        <p><?php echo $strings['our_vision_paragraph']; ?></p>

        <h2><?php echo $strings['why_choose_title']; ?></h2>
        <ul>
            <?php foreach ($strings['why_choose_content'] as $item): ?>
                <li>**<?php echo $item; ?>**</li>
            <?php endforeach; ?>
        </ul>

        <p><?php echo $strings['closing_paragraph']; ?></p>

        <p>Pour toute question ou suggestion, n'hésitez pas à <a href="contact.php"><?php echo $strings['contact_us_link']; ?></a>.</p>
    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>