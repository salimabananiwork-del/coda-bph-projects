<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/nav.inc.php";

$message = $_GET["message"] ?? "Une erreur inconnue est survenue.";
$message = htmlspecialchars($message);

$html = <<<HTML
<div class="container mt-2">
    <h1>Oups, une erreur</h1>
    <p>$message</p>
    <a href="index.php">Retour à l'accueil</a>
</div>
HTML;

echo (new HTMLPage("Lowify - Erreur"))
    ->setupBootstrap()
        ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();