<?php
// Définit le type de contenu de la réponse HTTP comme un GIF
header('Content-Type: image/gif');

// --- Les images à utiliser ---
// Remplacez ces chemins par les images que vous avez générées et uploadées.
// Assurez-vous que les chemins sont corrects.
$images = [
    'uploads/gif_frames/frame1.png',
    'uploads/gif_frames/frame2.png',
    'uploads/gif_frames/frame3.png',
    'uploads/gif_frames/frame4.png',
];

// Définit les paramètres du GIF
$delay = 100; // Délai entre les images en centièmes de seconde (100 = 1 seconde)
$loops = 0;   // Nombre de boucles (0 = infinies)

// Crée un objet pour le GIF
$gif = new Imagick();
$gif->setFormat('gif');

// Parcourt chaque image pour l'ajouter au GIF
foreach ($images as $image_path) {
    if (file_exists($image_path)) {
        $frame = new Imagick($image_path);
        // Définit le délai pour l'image
        $frame->setImageDelay($delay);
        // Ajoute l'image comme un nouveau cadre
        $gif->addImage($frame);
    }
}

// Ajoute la propriété de boucle
$gif->setImageIterations($loops);

// Écrit le GIF final
echo $gif;

// Nettoyage de l'objet
$gif->destroy();

?>