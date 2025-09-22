<?php
// Assurez-vous que la session est démarrée avant d'utiliser $_SESSION
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'lang.php';

?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="photo/star_stream_logo_final.PNG" type="image/png">
    <title>StarStream</title>
    <link rel="stylesheet" href="font/font-awesome-icon/fontawesome offline docs/css/all.min.css">
    <style>
        :root {
            --primary-color: #e50914;
            --secondary-color: #b3b3b3;
            --background-color: #000;
            --text-color: #e5e5e5;
            --border-color: #222;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding-top: 80px; /* Add padding to body to prevent content from being hidden by fixed header */
        }

        header {
            background-color: var(--background-color);
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            box-sizing: border-box; /* Ensures padding is included in the width */
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.5);
            transition: all 0.3s ease;
        }

        .logo img {
            height: 80px;
            width: 100px;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        nav a {
            color: var(--text-color);
            text-decoration: none;
            font-size: 1.1em;
            padding: 5px 0;
            position: relative;
            transition: color 0.3s ease, transform 0.3s ease;
            display: inline-block;
        }

        nav a:hover {
            color: var(--secondary-color);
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
            background-color: var(--primary-color);
            transform-origin: bottom right;
            transition: transform 0.3s ease-out;
        }

        nav a:hover::after {
            transform: scaleX(1);
            transform-origin: bottom left;
        }

        /* Search Bar */
        .search-bar {
            display: flex;
            align-items: center;
        }

        .search-bar form {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .search-bar input[type="search"] {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: var(--text-color);
            transition: width 0.3s ease;
            width: 150px;
        }
        
        .search-bar input[type="search"]:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .search-bar button {
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            background-color: var(--primary-color);
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .search-bar button:hover {
            background-color: #ff0b16;
        }

        /* Auth Section & User Dropdown */
        .auth {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .auth a, .user-menu > a {
            color: var(--text-color);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            border: 1px solid var(--text-color);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .auth a:hover, .user-menu > a:hover {
            background-color: var(--text-color);
            color: var(--background-color);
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
            color: var(--text-color);
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border: none;
            margin: 0;
            text-align: left;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .user-menu .dropdown-content a:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .user-menu:hover .dropdown-content {
            display: block;
        }

        /* Language Switcher */
        .lang-switcher {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: 20px;
            font-size: 14px;
        }

        .lang-switcher a {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: bold;
            transition: color 0.2s ease-in-out;
            padding: 0;
            border: none;
        }

        .lang-switcher a:hover {
            color: var(--text-color);
        }

        .lang-switcher a.active {
            color: var(--text-color);
            text-decoration: underline;
        }

        .lang-switcher a img {
            width: 25px;
            height: 20px;
        }

        /* ========================================================================== */
        /* RESPONSIVENESS - MEDIA QUERIES                                               */
        /* ========================================================================== */

        .menu-toggle {
            display: none;
            flex-direction: column;
            cursor: pointer;
            margin-left: 20px;
        }

        .menu-toggle span {
            height: 3px;
            width: 25px;
            background-color: var(--text-color);
            margin-bottom: 4px;
            border-radius: 2px;
            transition: all 0.3s ease-in-out;
        }

        .menu-toggle.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }
        .menu-toggle.active span:nth-child(2) {
            opacity: 0;
        }
        .menu-toggle.active span:nth-child(3) {
            transform: rotate(-45deg) translate(5px, -5px);
        }

        /* --- Tablets (max 1024px) --- */
        @media (max-width: 1024px) {
            header {
                padding: 0px 20px;
            }
            .search-bar input[type="search"] {
                width: 120px;
            }
        }

        /* --- Mobile (max 768px) --- */
        @media (max-width: 768px) {
            header {
                flex-wrap: nowrap;
                justify-content: space-between;
                padding: 10px 15px;
            }

            .logo {
                order: 1;
            }

            .search-bar {
                order: 2;
                margin-left: auto;
            }
            .search-bar input[type="search"] {
                width: 100px;
            }

            .auth {
                order: 3;
                margin-left: 10px;
            }

            .menu-toggle {
                display: flex;
                order: 4;
            }

            nav {
                display: none;
                flex-direction: column;
                width: 100%;
                background-color: #222;
                position: absolute;
                top: 100%;
                left: 0;
                z-index: 99;
                box-shadow: 0 5px 10px rgba(0, 0, 0, 0.5);
                border-top: 1px solid #444;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.5s ease-out; /* Slower, smoother transition */
            }

            nav.active {
                display: flex;
                max-height: 500px; /* Adjust as needed */
                padding: 10px 0;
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
            
            .auth .user-menu .dropdown-content {
                right: 0;
                left: auto;
            }

            .lang-switcher {
                display: flex;
                margin-left: 0;
                margin-top: 10px;
                order: 5;
                justify-content: center;
                width: 100%;
                padding: 10px;
            }
        }

        /* --- Very small screens (max 480px) --- */
        @media (max-width: 480px) {
            header {
                flex-wrap: wrap;
                justify-content: center;
                padding: 8px 10px;
            }

            .logo {
                flex-basis: 100%;
                text-align: center;
                order: 1;
            }

            .search-bar {
                flex-basis: 100%;
                order: 2;
                margin: 10px 0;
                justify-content: center;
            }
            .search-bar input[type="search"] {
                width: 100%;
            }
            
            .auth {
                flex-basis: 100%;
                order: 3;
                margin-left: 0;
                justify-content: center;
                gap: 10px;
            }
            .auth a {
                padding: 6px 10px;
                font-size: 0.9em;
            }
            .user-menu > a {
                padding: 6px 10px;
                font-size: 0.9em;
            }

            .menu-toggle {
                order: 4;
            }
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo"><img src="photo/star_stream_logo_final.PNG" alt="Logo StarStream"></a>

    <div class="menu-toggle" id="mobile-menu">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="main-nav">
        <a href="index.php"><?php echo $strings['header_home']; ?></a>
        <a href="catalogues.php"><?php echo $strings['header_catalog']; ?></a>
        <a href="genres.php"><?php echo $strings['header_genres']; ?></a>
        <a href="about.php"><?php echo $strings['header_about']; ?></a>
        <a href="contact.php">Contact</a>
        <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true && isset($_SESSION["role"]) && $_SESSION["role"] == 'admin'): ?>
            <a href="admin_dashboard.php"><?php echo $strings['header_admin']; ?></a>
        <?php endif; ?>
        <div class="lang-switcher mobile-only">
            <a href="?lang=fr" class="<?php echo ($current_lang === 'fr') ? 'active' : ''; ?>"><img src="photo/df.PNG" alt=""></a> |
            <a href="?lang=en" class="<?php echo ($current_lang === 'en') ? 'active' : ''; ?>"><img src="photo/da.PNG" alt="" srcset=""></a>
        </div>
    </nav>
    
    <div class="search-bar">
        <form action="catalogue.php" method="get" id="search-form">
            <input type="search" name="search" placeholder="<?php echo $strings['search']; ?>" id="searc" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';?>">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>

    <div class="auth">
        <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
            <div class="user-menu">
                <a href="#"><i class="fas fa-user-astronaut"></i> <?php echo htmlspecialchars($_SESSION["username"]); ?> <i class="fas fa-caret-down"></i></a>
                <div class="dropdown-content">
                    <a href="profile.php"><?php echo $strings['header_profile']; ?></a>
                    <a href="favorites.php"><?php echo $strings['header_favorites']; ?></a>
                    <a href="history.php"><?php echo $strings['header_history']; ?></a>
                    <a href="logout.php"><?php echo $strings['logout_button']; ?></a>
                </div>
            </div>
        <?php else: ?>
            <a href="login.php"><?php echo $strings['login_button']; ?></a>
            <a href="register.php"><?php echo $strings['register_button']; ?></a>
        <?php endif; ?>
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
            });
        }
    });
</script>

</body>
</html>