
<style>
/* Header */
header {
            background-color: #000;
            padding: 0px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #222;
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

        /* Search Bar */
        .search-bar input {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #e5e5e5;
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
            top: calc(100% + 5px); /* Positionne le menu sous le lien utilisateur */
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
nav {
    display: flex; /* Utiliser flexbox pour les liens de navigation */
    align-items: center;
}

nav a {
    color: #e5e5e5;
    text-decoration: none;
    margin: 0 15px;
    font-size: 1.1em;
    padding: 5px 0; /* Ajout d'un petit padding pour l'animation */
    position: relative; /* Pour positionner l'underline ou autre effet */
    transition: color 0.3s ease, transform 0.3s ease; /* Transition pour plusieurs propriétés */
    display: inline-block; /* Pour que le transform s'applique correctement */
}

nav a:hover {
    color: gray; /* Couleur de survol */
    transform: translateY(-2px); /* Léger mouvement vers le haut */
}

/* Animation de soulignement qui glisse au survol */
nav a::after {
    content: '';
    position: absolute;
    width: 100%;
    transform: scaleX(0); /* Invisible par défaut */
    height: 2px;
    bottom: 0;
    left: 0;
    background-color: #e50914; /* Couleur de la barre rouge */
    transform-origin: bottom right; /* Point de départ de l'animation */
    transition: transform 0.3s ease-out;
}

nav a:hover::after {
    transform: scaleX(1); /* Devient visible au survol */
    transform-origin: bottom left; /* Point d'arrivée de l'animation */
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
        margin-right: 10px; /* Ajuster la marge de la nav */
    }

    nav a {
        margin: 0 10px; /* Réduire l'espace entre les liens */
        font-size: 1em; /* Légèrement plus petit */
    }

    .search-bar {
        margin-left: 10px; /* Ajuster la marge de la barre de recherche */
    }

    .search-bar input[type="text"] {
        width: 100px; /* Réduire la largeur par défaut sur tablette */
        flex-grow: 1; /* Permet à l'input de s'étirer */
        min-width: 40px;
    }

    .search-bar input[type="text"]:focus {
        width: 150px; /* Agrandir moins sur tablette */
    }

    .auth a {
        margin-left: 10px; /* Réduire l'espace entre les liens auth */
        padding: 6px 12px;
    }

    .auth .user-menu > a {
        padding: 6px 12px;
    }
}


/* --- Media Query pour les mobiles (max 768px de large) --- */
@media (max-width: 768px) { /* Changement de 1000px à 768px pour que certains styles s'appliquent plus tôt */
    header {
        flex-wrap: wrap; /* Permet aux éléments de passer à la ligne */
        justify-content: space-between; /* Assure que le logo et les éléments essentiels sont aux extrémités */
        padding: 10px 15px;
    }

    .logo {
        flex-grow: 1; /* Permet au logo de prendre plus d'espace si nécessaire */
        margin-right: auto; /* Pousse les autres éléments à droite */
    }

    /* Gérer la barre de recherche sur mobile - ELLE RESTE VISIBLE MAIS S'ADAPTE */
    .search-bar {
        order: 2; /* Positionner la barre de recherche après le logo */
        margin-left: 0; /* Réinitialiser la marge */
        margin-right: 15px; /* Espacement avec les autres éléments à droite */
        flex-basis: auto; /* Laisse flexbox gérer la largeur, mais elle peut passer à la ligne */
        width: auto;
    }

    .search-bar form {
        display: flex; /* S'assurer qu'il est toujours flex */
        flex-grow: 1; /* Permettre au formulaire de prendre l'espace */
    }

    .search-bar input[type="text"] {
        width: 80px; /* Encore plus petit sur mobile */
        flex-grow: 1; /* Remplir l'espace */
        min-width: 30px;
    }

    .search-bar input[type="text"]:focus {
        width: 120px;
    }

    /* Gérer la navigation (menu hamburger) */
    nav {
        display: none; /* Cacher la navigation principale par défaut */
        flex-direction: column; /* Les liens du menu hamburger seront en colonne */
        width: 100%; /* Occupe toute la largeur sous l'en-tête */
        background-color: #222; /* Fond pour le menu déroulant */
        position: absolute; /* Positionner sous l'en-tête */
        top: 100%; /* Juste en dessous du header */
        left: 0;
        z-index: 1000; /* Assurer qu'il est au-dessus d'autres contenus */
        box-shadow: 0 5px 10px rgba(0, 0, 0, 0.5);
        padding: 10px 0;
        border-top: 1px solid #444;
        max-height: 0; /* Pour l'animation de slide-down */
        overflow: hidden;
        transition: max-height 0.3s ease-out, padding 0.3s ease-out;
    }
    /* Afficher la navigation quand elle a la classe 'active' */
    nav.active {
        display: flex; /* Rendre visible */
        max-height: 500px; /* Une valeur suffisamment grande pour le contenu */
        padding-top: 10px;
        padding-bottom: 10px;
    }

    nav a {
        margin: 8px 20px; /* Marge pour les liens du menu mobile */
        text-align: left;
        padding: 8px 0;
        border-bottom: 1px solid #333; /* Séparateur */
        width: auto; /* Laisser la largeur s'adapter au contenu */
    }
    nav a:last-child {
        border-bottom: none;
    }

    /* Gérer la section d'authentification */
    .auth {
        order: 4; /* Déplacer l'authentification après le hamburger ou la recherche */
        margin-left: 15px;
        flex-basis: auto; /* Permettre à flexbox de décider de la largeur */
    }

    /* Afficher l'icône du menu hamburger */
    .menu-toggle {
        display: flex;
        order: 3; /* Placer l'icône après la barre de recherche */
        margin-left: 15px; /* Ajuster la marge */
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
        flex-direction: column; /* Empiler les liens "Se connecter"/"S'inscrire" */
        align-items: flex-end; /* Aligner à droite */
        margin-left: 10px;
    }
    .auth a {
        margin-left: 0;
        margin-top: 8px; /* Espace entre les liens empilés */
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

    /* Réduire la taille des boutons de recherche sur très petit écran */
    .search-bar button {
        padding: 6px 8px;
        font-size: 0.9em;
    }
}
</style>

<header>
    <a href="index.php" class="logo"><img src="photo/star_stream_logo_final.PNG" alt="Logo StarStream" style="width: 120px; height: 80px"></a>

    <div class="menu-toggle" id="mobile-menu">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="main-nav"> <a href="index.php">Accueil</a>
        <a href="catalogue.php">Catalogue</a>
        <a href="nouveautes.php">Nouveautés</a>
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
                <a href="#"><i class="fas fa-user-astronaut"></i>  <?php echo htmlspecialchars($_SESSION["username"]); ?> <i class="fas fa-caret-down"></i></a>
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

        // La logique pour mobileSearchToggle a été supprimée car la barre de recherche est toujours visible.

        // Gère le clic sur le menu hamburger
        if (menuToggle && mainNav && header) {
            menuToggle.addEventListener('click', function() {
                mainNav.classList.toggle('active'); // Active/désactive l'affichage du menu de navigation
                menuToggle.classList.toggle('active'); // Anime l'icône du hamburger
                header.classList.toggle('menu-open'); // Classe pour ajustements globaux du header

                // Puisque la barre de recherche est toujours visible, il n'y a pas de logique de fermeture ici.
            });
        }
    });
</script>