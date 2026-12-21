<?php

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";

$id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    handleError("Identifiant d'artiste invalide");
}

$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

$artistInfos = [];
try {
    $artistInfos = $db->executeQuery(<<<SQL
        SELECT *
        FROM artist
        WHERE id = :id
    SQL, ["id" => $id]);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération de l'artiste");
}

if (empty($artistInfos)) {
    handleError("Artiste non trouvé");
}

$artist = $artistInfos[0];

$name      = htmlspecialchars($artist["name"]);
$biography = htmlspecialchars($artist["biography"]);
$cover     = htmlspecialchars($artist["cover"]);
$listeners = (int) $artist["monthly_listeners"];

$html = <<<HTML
<div class="container mt-2">
    <img src="$cover" alt="$name" style="width:200px; height:200px; object-fit:cover; border-radius:50%;">
    <h1>$name</h1>
    <p>$listeners auditeurs mensuels</p>
    <p>$biography</p>
</div>
HTML;

echo (new HTMLPage("Lowify - $name"))
    ->setupBootstrap()
    ->setupNavigationTransition()
    ->addContent($html)
    ->render();