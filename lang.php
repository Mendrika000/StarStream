<?php


$lang = array(
    'fr' => array(
        // En-tête (entete.php)
        'header_home' => 'Accueil',
        'header_catalog' => 'Catalogues',
        'header_genres' => 'Genres',
        'header_about' => 'A propos',
        'header_favorites' => 'Mes Favoris',
        'header_history' => 'Historique',
        'header_profile' => 'Mon Profil',
        'header_admin' => 'Tableau de bord Admin',
        'search_placeholder' => 'Rechercher des vidéos...',
        'login_button' => 'Se connecter',
        'register_button' => 'S\'inscrire',
        'logout_button' => 'Déconnexion',
        'guest' => 'Invité',
        'logged_in_as' => 'Connecté en tant que',

        'all_genres' => 'Tous les Genres',
        'genre_title' => 'Genre',
        'all_videos' => 'Toutes les Vidéos',
        'genre_not_found' => 'Le genre n\'existe pas.',
        'sort_by' => 'Trier par',
        'newest' => 'Le plus récent',
        'oldest' => 'Le plus ancien',
        'most_viewed' => 'Le plus vu',
        'title_az' => 'Titre (A-Z)',
        'no_videos_found' => 'Aucune vidéo trouvée pour ce genre.',
        'views' => 'Vues',
        'published_on' => 'Publié le',
        'explor' => 'Explorer par genre',
        'vid' => 'Vidéo',
        'disp' => 'disponible',


        'search' => 'Recherche...',
        
        // Pied de page (footer)
        'copyright' => '&copy; 2025 StarStream. Tous droits réservés.',
        
        // Page À propos (about.php)
        'about_title' => 'À propos de StarStream',
        'intro_paragraph' => 'Bienvenue sur StarStream, votre destination ultime pour le divertissement en ligne ! Nous nous engageons à vous offrir une expérience de streaming inégalée, avec une vaste bibliothèque de films, séries, documentaires et contenus exclusifs, accessibles à tout moment et partout.',
        'mission_paragraph' => 'Notre mission est de rendre le divertissement de qualité accessible à tous. Nous croyons que chacun devrait pouvoir accéder à ses histoires préférées, découvrir de nouveaux mondes et partager des moments mémorables, le tout depuis le confort de son foyer ou en déplacement.',
        'our_vision_title' => 'Notre Vision',
        'our_vision_paragraph' => 'Nous aspirons à être la plateforme de streaming de référence, reconnue pour sa diversité de contenu, sa facilité d\'utilisation et son engagement envers la satisfaction de ses utilisateurs. Nous travaillons constamment à l\'amélioration de notre service, en ajoutant de nouvelles fonctionnalités et en enrichissant notre catalogue pour répondre à tous les goûts.',
        'why_choose_title' => 'Pourquoi choisir StarStream ?',
        'why_choose_content' => array(
            'Contenu Varié : Des milliers de titres, des classiques intemporels aux dernières nouveautés.',
            'Qualité Exceptionnelle : Profitez de vos contenus en haute définition pour une immersion totale.',
            'Accessibilité : Regardez sur tous vos appareils (ordinateur, tablette, smartphone, smart TV).',
            'Expérience Personnalisée : Des recommandations basées sur vos préférences.',
            'Support Dévoué : Une équipe à votre écoute pour toute question ou problème.'
        ),
        'closing_paragraph' => 'Nous sommes passionnés par le divertissement et nous espérons que vous apprécierez votre voyage avec StarStream. Merci de faire partie de notre communauté !',
        'contact_us_link' => 'nous contacter',
        
        // Page Contact (contact.php)
        'contact_title' => 'Contactez-nous',
        'contact_intro' => 'Nous sommes à votre écoute ! Remplissez le formulaire ci-dessous pour nous envoyer un message.',
        'form_name_label' => 'Votre Nom',
        'form_email_label' => 'Votre Email',
        'form_message_label' => 'Votre Message',
        'form_send_button' => 'Envoyer le message',
        'contact_info_title' => 'Vous pouvez aussi nous joindre directement :',
        'contact_info_email' => 'Email',
        'contact_info_phone' => 'Téléphone',
        'contact_info_address' => 'Adresse',
        'contact_name_err' => 'Veuillez entrer votre nom.',
        'contact_email_err' => 'Veuillez entrer une adresse email valide.',
        'contact_message_err' => 'Veuillez entrer votre message.',
        'contact_success' => 'Votre message a été envoyé avec succès !',

        'page_title_admin_dashboard' => 'Tableau de bord Admin',
        'admin_dashboard_title' => 'Tableau de bord Administrateur',
        'hello_admin' => 'Bonjour, %s',
        'upload_video_title' => 'Uploader une nouvelle vidéo',
        'video_title_label' => 'Titre de la vidéo',
        'video_description_label' => 'Description de la vidéo',
        'video_file_label' => 'Fichier vidéo (MP4, AVI, MOV)',
        'thumbnail_file_label' => 'Miniature (JPEG, PNG)',
        'video_genres_label' => 'Genres de la vidéo',
        'series_label' => 'Série (optionnel)',
        'no_series_option' => '-- Aucune série --',
        'no_genres_available' => 'Aucun genre disponible. Veuillez <a href="manage_genres.php">ajouter des genres</a> d\'abord.',
        'upload_button' => 'Uploader la vidéo',
        'quick_stats_title' => 'Statistiques rapides',
        'total_videos' => 'Nombre total de vidéos',
        'upload_success' => 'Vidéo téléchargée avec succès !',
        'upload_error' => 'Erreur lors du téléchargement de la vidéo.',
        'title_error' => 'Veuillez entrer un titre.',
        'description_error' => 'Veuillez entrer une description.',
        'video_file_error' => 'Veuillez sélectionner un fichier vidéo valide.',
        'thumbnail_file_error' => 'Veuillez sélectionner un fichier miniature valide.',
        'genres_error' => 'Veuillez sélectionner au moins un genre.',
        'file_upload_error' => 'Erreur de téléchargement : ',
        'file_type_error' => 'Le type de fichier n\'est pas supporté. Seuls %s sont autorisés.',

        
        'page_title_manage_genres' => 'Gestion des genres',
        'page_title_manage_users' => 'Gestion des utilisateurs',
        'manage_video' => 'Gestion des vidéos',
        'manage_comment' => 'Gestion des commentaires',
        'manage_serie' => 'Gestion des séries',
        'assign' => 'Assignation des genres aux vidéos',
        'pop' => 'Vidéo populaires',
        'last' => 'Dernières vidéos ajoutées',
        'charg' => 'Charger plus',
        'ved' => 'vidéo vedette',
        'popu' => 'Le plus populaire',


        'cat' => 'Catalogue de vidéo',
        'rec' => 'Plus récent',
        'anc' => 'Plus ancien',
        'vue' => 'Plus vues',
        'tit' => 'Titre A-Z',
        '12' => '12 par page',
        '24' => '24 par page',
        '48' => '48 par page',
        'next' => 'Suivant',
        'prev' => 'Précédent',
        'cha' => 'Chargement',


    ),
    'en' => array(
        // Header (entete.php)
        'header_home' => 'Home',
        'header_catalog' => 'Catalogues',
        'header_genres' => 'Genres',
        'header_about' => 'About',
        'header_favorites' => 'My Favorites',
        'header_history' => 'History',
        'header_profile' => 'My Profile',
        'header_admin' => 'Admin Dashboard',
        'search_placeholder' => 'Search for videos...',
        'login_button' => 'Login',
        'register_button' => 'Sign Up',
        'logout_button' => 'Logout',
        'guest' => 'Guest',
        'logged_in_as' => 'Logged in as',

        'all_genres' => 'All Genres',
        'genre_title' => 'Genre',
        'all_videos' => 'All Videos',
        'genre_not_found' => 'Genre does not exist.',
        'sort_by' => 'Sort by',
        'newest' => 'Newest',
        'oldest' => 'Oldest',
        'most_viewed' => 'Most Viewed',
        'title_az' => 'Title (A-Z)',
        'no_videos_found' => 'No videos found for this genre.',
        'views' => 'Views',
        'published_on' => 'Published on',
        'explor' => 'Explore by genre',
        'vid' => 'video',
        'disp' => 'available',


        'search' => 'Search...',

        // Footer
        'copyright' => '&copy; 2025 StarStream. All rights reserved.',
        
        // About Page (about.php)
        'about_title' => 'About StarStream',
        'intro_paragraph' => 'Welcome to StarStream, your ultimate destination for online entertainment! We are committed to providing you with an unparalleled streaming experience, with a vast library of movies, series, documentaries, and exclusive content, accessible anytime, anywhere.',
        'mission_paragraph' => 'Our mission is to make quality entertainment accessible to everyone. We believe that everyone should be able to access their favorite stories, discover new worlds, and share memorable moments, all from the comfort of their home or on the go.',
        'our_vision_title' => 'Our Vision',
        'our_vision_paragraph' => 'We aspire to be the go-to streaming platform, recognized for its content diversity, ease of use, and commitment to user satisfaction. We are constantly working to improve our service by adding new features and enriching our catalog to cater to all tastes.',
        'why_choose_title' => 'Why choose StarStream?',
        'why_choose_content' => array(
            'Varied Content: Thousands of titles, from timeless classics to the latest releases.',
            'Exceptional Quality: Enjoy your content in high definition for total immersion.',
            'Accessibility: Watch on all your devices (computer, tablet, smartphone, smart TV).',
            'Personalized Experience: Recommendations based on your preferences.',
            'Dedicated Support: A team ready to assist you with any questions or issues.'
        ),
        'closing_paragraph' => 'We are passionate about entertainment and we hope you enjoy your journey with StarStream. Thank you for being part of our community!',
        'contact_us_link' => 'contact us',
        
        // Contact Page (contact.php)
        'contact_title' => 'Contact Us',
        'contact_intro' => 'We are here to help! Fill out the form below to send us a message.',
        'form_name_label' => 'Your Name',
        'form_email_label' => 'Your Email',
        'form_message_label' => 'Your Message',
        'form_send_button' => 'Send Message',
        'contact_info_title' => 'You can also reach us directly:',
        'contact_info_email' => 'Email',
        'contact_info_phone' => 'Phone',
        'contact_info_address' => 'Address',
        'contact_name_err' => 'Please enter your name.',
        'contact_email_err' => 'Please enter a valid email address.',
        'contact_message_err' => 'Please enter your message.',
        'contact_success' => 'Your message has been sent successfully!',

        'page_title_admin_dashboard' => 'Admin Dashboard',
        'admin_dashboard_title' => 'Administrator Dashboard',
        'hello_admin' => 'Hello, %s',
        'upload_video_title' => 'Upload New Video',
        'video_title_label' => 'Video Title',
        'video_description_label' => 'Video Description',
        'video_file_label' => 'Video File (MP4, AVI, MOV)',
        'thumbnail_file_label' => 'Thumbnail (JPEG, PNG)',
        'video_genres_label' => 'Video Genres',
        'series_label' => 'Series (optional)',
        'no_series_option' => '-- No Series --',
        'no_genres_available' => 'No genres available. Please <a href="manage_genres.php">add genres</a> first.',
        'upload_button' => 'Upload Video',
        'quick_stats_title' => 'Quick Stats',
        'total_videos' => 'Total Videos Count',
        'upload_success' => 'Video uploaded successfully!',
        'upload_error' => 'Error uploading video.',
        'title_error' => 'Please enter a title.',
        'description_error' => 'Please enter a description.',
        'video_file_error' => 'Please select a valid video file.',
        'thumbnail_file_error' => 'Please select a valid thumbnail file.',
        'genres_error' => 'Please select at least one genre.',
        'file_upload_error' => 'Upload error: ',
        'file_type_error' => 'File type not supported. Only %s are allowed.',

        'page_title_manage_genres' => 'Manage Genres',
        'page_title_manage_users' => 'Manage Users',
        'manage_video' => 'Manage video',
        'manage_comment' => 'Manage comments',
        'manage_serie' => 'Manage series',
        'assign' => 'Assignment of genres to videos',

        'pop' => 'Popular videos',
        'last' => 'Latest videos added',
        'charg' => 'load more',
        'ved' => 'featured video',
        'popu' => 'The most popular',


        'cat' => 'Video catalog',
        'rec' => 'More recent',
        'anc' => 'More older',
        'vue' => 'most viewed',
        'tit' => 'Title A-Z',
        '12' => '12 per page',
        '24' => '24 per page',
        '48' => '48 per page',
        'next' => 'Next',
        'prev' => 'preceding',
        'cha' => 'Loading',
    )
);

$current_lang = 'fr';
if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $lang)) {
    $current_lang = $_GET['lang'];
    $_SESSION['lang'] = $current_lang;
} elseif (isset($_SESSION['lang']) && array_key_exists($_SESSION['lang'], $lang)) {
    $current_lang = $_SESSION['lang'];
}

$strings = $lang[$current_lang];

?>