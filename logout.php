<?php
error_reporting(E_ALL);
ini_set('display_errors', 1); // Correction pour 'display_error' en 'display_errors'

// logout.php
session_start();
require_once 'config.php';
$_SESSION = array();

// Détruire la session.
session_destroy();

// Rediriger vers la page de connexion ou d'accueil
header("location: login.php");
exit;
?>