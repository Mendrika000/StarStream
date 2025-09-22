<?php
// profile.php
require_once 'config.php';
session_start();

// Rediriger si l'utilisateur n'est pas connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$loggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
$username = htmlspecialchars($_SESSION["username"]);
$email = htmlspecialchars($_SESSION["email"]); // Assurez-vous que l'email est stocké en session lors de la connexion
$userRole = htmlspecialchars($_SESSION["role"]);

// --- Fetch profile picture path from database ---
$profilePicture = 'default.jpg'; // Default image if none is set
if ($loggedIn) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($dbProfilePicture);
    $stmt->fetch();
    $stmt->close();

    if ($dbProfilePicture) {
        $profilePicture = htmlspecialchars($dbProfilePicture);
    }
}
// --- End fetch profile picture path ---

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>Mon Profil</title>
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
</head>
<body>
    <?php include 'entete.php' ; ?>

    <main>
        <h1>Mon Profil</h1>
        <div class="profile-picture-container">
            <img src="uploads/<?php echo $profilePicture; ?>" alt="Photo de profil" class="profile-picture">
            <form action="upload_profile_pic.php" method="post" enctype="multipart/form-data" class="upload-form">
                <label for="profile_pic">Changer la photo de profil :</label>
                <input type="file" name="profile_pic" id="profile_pic" accept="image/*">
                <button type="submit">Uploader</button>
            </form>
        </div>

        <div class="profile-info">
            <p><strong>Nom d'utilisateur :</strong> <?php echo $username; ?></p>
            <p><strong>Adresse E-mail :</strong> <?php echo $email; ?></p>
            <p><strong>Rôle :</strong> <?php echo $userRole; ?></p>
            </div>
        <div class="profile-actions">
            <a href="edit_profile.php">Modifier le profil</a>
            <a href="change_password.php">Changer le mot de passe</a>
            </div>
    </main>

    <?php include 'footer.php' ; ?>
</body>
</html>