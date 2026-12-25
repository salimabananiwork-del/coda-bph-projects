<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/components.inc.php";
require_once "inc/nav.inc.php";

$db = null;
try {
  $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
  handleError("Impossible de se connecter à la base de données");
}

$artists = [];
try {
  $artists = $db->executeQuery(<<<SQL
  SELECT * FROM artist
  SQL);
} catch (PDOException $e) {
  handleError("Erreur lors de la récupération des artistes.");
}

$artistList = "";
foreach($artists as $artist) {
    $artistList .= renderArtistCard($artist);
}

$html = <<<HTML
<style>
.artist-list { display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 20px; list-style: none; padding: 0; }
    .artist-list > * { flex: 0 0 150px; text-align: center; }
    .artist-list img { width: 150px; height: 150px; object-fit: cover; border-radius: 50%; }
</style>

<div class="container mt-2">
    <h1>
        Artistes
    </h1>

    <ul class="artist-list">
        $artistList
    </ul>
</div>
HTML;

echo (new HTMLPage("Lowify - Artistes"))
  ->setupBootstrap()
      ->addStylesheet("css/style.css")
  ->setupNavigationTransition()
  ->addContent(renderNavbar())
  ->addContent($html)
  ->render();