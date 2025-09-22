<?php
// Assurez-vous que la session est démarrée avant d'utiliser $_SESSION
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>StarStream</title>
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    <style>
        header {
            background-color: #000;
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
            position: fixed; /* Rendre l'en-tête fixe */
            top: 0;
            left: 0;
            width: 100%;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.5);
            transition: all 0.3s ease;
        }

        nav {
            display: flex;
            align-items: center;
        }

        nav a {
            color: #e5e5e5;
            text-decoration: none;
            margin: 0 15px;
            font-size: 1.1em;
            padding: 5px 0;
            position: relative;
            transition: color 0.3s ease, transform 0.3s ease;
            display: inline-block;
        }

        nav a:hover {
            color: #b3b3b3;
            transform: translateY(-2px);
        }

        nav a::after {
            content: '';
            position: absolute;
            width: 100%;
            transform: scaleX(0);
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: #e50914;
            transform-origin: bottom right;
            transition: transform 0.3s ease-out;
        }

        nav a:hover::after {
            transform: scaleX(1);
            transform-origin: bottom left;
        }

        /* Search Bar */
        .search-bar input {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #e5e5e5;
            transition: width 0.4s ease;
        }

        .search-bar input:focus {
            width: 180px; /* Agrandit l'input au focus */
        }

        .search-bar button {
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            background-color: #e50914;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .search-bar button:hover {
            background-color: #ff0b16;
        }

        /* Auth Section & User Dropdown */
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
            top: calc(100% + 5px);
        }

        .user-menu .dropdown-content a {
            color: #e5e5e5;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border: none;
            margin: 0;
            text-align: left;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .user-menu .dropdown-content a:hover {
            background-color: #e50914;
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        /* ========================================================================== */
        /* RESPONSIVITÉ - MEDIA QUERIES                                               */
        /* ========================================================================== */

        /* Par défaut, cacher l'icône du menu hamburger */
        .menu-toggle {
            display: none;
        }

        /* Styles pour l'icône du menu hamburger */
        .menu-toggle {
            flex-direction: column;
            cursor: pointer;
            margin-left: 20px;
        }

        .menu-toggle span {
            height: 3px;
            width: 25px;
            background-color: #e5e5e5;
            margin-bottom: 4px;
            border-radius: 2px;
            transition: all 0.3s ease-in-out;
        }

        /* Animation de l'icône du menu hamburger en croix */
        .menu-toggle.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }
        .menu-toggle.active span:nth-child(2) {
            opacity: 0;
        }
        .menu-toggle.active span:nth-child(3) {
            transform: rotate(-45deg) translate(5px, -5px);
        }


        /* --- Media Query pour les tablettes (entre 769px et 1024px) --- */
        @media (max-width: 1024px) {
            header {
                padding: 10px;
            }

            nav {
                margin-right: 10px;
            }

            nav a {
                margin: 0 10px;
                font-size: 1em;
            }

            .search-bar {
                margin-left: 10px;
            }

            .search-bar input[type="text"] {
                width: 100px;
                flex-grow: 1;
                min-width: 40px;
            }

            .search-bar input[type="text"]:focus {
                width: 150px;
            }

            .auth a {
                margin-left: 10px;
                padding: 6px 12px;
            }

            .auth .user-menu > a {
                padding: 6px 12px;
            }
        }


        /* --- Media Query pour les mobiles (max 768px de large) --- */
        @media (max-width: 768px) {
            header {
                flex-wrap: wrap;
                justify-content: space-between;
                padding: 10px 15px;
            }

            .logo {
                flex-grow: 1;
                margin-right: auto;
            }

            .search-bar {
                order: 2;
                margin-left: 0;
                margin-right: 15px;
                flex-basis: auto;
                width: auto;
            }

            .search-bar form {
                display: flex;
                flex-grow: 1;
            }

            .search-bar input[type="text"] {
                width: 80px;
                flex-grow: 1;
                min-width: 30px;
            }

            .search-bar input[type="text"]:focus {
                width: 120px;
            }

            nav {
                display: none;
                flex-direction: column;
                width: 100%;
                background-color: #222;
                position: absolute;
                top: 100%;
                left: 0;
                z-index: 1000;
                box-shadow: 0 5px 10px rgba(0, 0, 0, 0.5);
                padding: 10px 0;
                border-top: 1px solid #444;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease-out, padding 0.3s ease-out;
            }

            nav.active {
                display: flex;
                max-height: 500px;
                padding-top: 10px;
                padding-bottom: 10px;
            }

            nav a {
                margin: 8px 20px;
                text-align: left;
                padding: 8px 0;
                border-bottom: 1px solid #333;
                width: auto;
            }
            nav a:last-child {
                border-bottom: none;
            }

            .auth {
                order: 4;
                margin-left: 15px;
                flex-basis: auto;
            }

            .menu-toggle {
                display: flex;
                order: 3;
                margin-left: 15px;
            }
        }

        /* --- Media Query pour les très petits écrans (ex: petits smartphones) --- */
        @media (max-width: 480px) {
            header {
                padding: 8px 10px;
            }
            .logo img {
                width: 100px;
                height: 70px;
            }

            .auth {
                flex-direction: column;
                align-items: flex-end;
                margin-left: 10px;
            }
            .auth a {
                margin-left: 0;
                margin-top: 8px;
                padding: 6px 10px;
                font-size: 0.9em;
            }
            .auth .user-menu > a {
                padding: 6px 10px;
                font-size: 0.9em;
            }
            .auth .user-menu .dropdown-content {
                min-width: 140px;
            }
            .auth .user-menu .dropdown-content a {
                padding: 10px 12px;
                font-size: 0.9em;
            }

            .search-bar button {
                padding: 6px 8px;
                font-size: 0.9em;
            }
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo"><img src="photo/star_stream_logo_final.PNG" alt="Logo StarStream" style="width: 100px; height: 80px"></a>

    <div class="menu-toggle" id="mobile-menu">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="main-nav">
        <a href="index.php">Accueil</a>
        <a href="catalogues.php">Catalogue</a>
        <a href="genres.php">Genres</a>
        <a href="about.php">A propos</a>
        <a href="contact.php">Contact</a>
        <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true && isset($_SESSION["role"]) && $_SESSION["role"] == 'admin'): ?>
            <a href="admin_dashboard.php">Admin Dashboard</a>
        <?php endif; ?>
    </nav>
    <div class="search-bar">
        <form action="catalogue.php" method="get" id="search-form">
            <input type="text" name="search" placeholder="Rechercher..." id="searc" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';?>">
            <button type="button" onclick="document.getElementById('searc').value = '';" style="margin-left: 5px; background-color: red; color: white; border: none; border-radius: 5px; padding: 8px 10px; cursor: pointer;"><i class="fas fa-times"></i></button>
            <button type="submit" style="margin-left: 5px; background-color: red; color: white; border: none; border-radius: 5px; padding: 8px 10px; cursor: pointer;"><i class="fas fa-search"></i></button>
        </form>
    </div>
    <div class="auth">
        <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
            <div class="user-menu">
                <a href="#"><i class="fas fa-user-astronaut"></i> <?php echo htmlspecialchars($_SESSION["username"]); ?> <i class="fas fa-caret-down"></i></a>
                <div class="dropdown-content">
                    <a href="profile.php">Mon Profil</a>
                    <a href="favorites.php">Mes Favoris</a>
                    <a href="history.php">Historique</a>
                    <a href="logout.php">Déconnexion</a>
                </div>
            </div>
        <?php else: ?>
            <a href="login.php">Se connecter</a>
            <a href="register.php">S'inscrire</a>
        <?php endif; ?>
    </div>
</header>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('mobile-menu');
        const mainNav = document.getElementById('main-nav');
        const header = document.querySelector('header');

        if (menuToggle && mainNav && header) {
            menuToggle.addEventListener('click', function() {
                mainNav.classList.toggle('active');
                menuToggle.classList.toggle('active');
                header.classList.toggle('menu-open');
            });
        }
    });
</script>

</body>
</html>