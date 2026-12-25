<?php
session_start();

// On vide la mémoire de la session
$_SESSION = [];

// On détruit la session
session_destroy();

// Retour à l'accueil
header("Location: index.php");
exit;
