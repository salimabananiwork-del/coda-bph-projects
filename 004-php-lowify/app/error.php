<?php

require_once "inc/page.inc.php";

$message = $_GET["message"] ?? "Une erreur inconnue est survenue.";
$message = htmlspecialchars($message);

$html = <<<HTML
<div class="container mt-2">
    <h1>Oups, une erreur</h1>
    <p>$message</p>
    <a href="artists.php">Retour à la liste des artistes</a>
</div>
HTML;

echo (new HTMLPage("Lowify - Erreur"))
    ->setupBootstrap()
        ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent($html)
    ->render();