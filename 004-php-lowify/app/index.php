<?php
session_start();


require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

// Top trending : les 5 artistes les plus écoutés
$topArtists = [];
try {
    $topArtists = $db->executeQuery(<<<SQL
        SELECT id, name, cover
        FROM artist
        ORDER BY monthly_listeners DESC
        LIMIT 5
    SQL);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des artistes populaires");
}

// Top sorties : les 5 albums les plus récents
$recentAlbums = [];
try {
    $recentAlbums = $db->executeQuery(<<<SQL
        SELECT id, name, cover
        FROM album
        ORDER BY release_date DESC
        LIMIT 5
    SQL);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des albums récents");
}

// Top albums : les 5 albums les mieux notés
$bestAlbums = [];
try {
    $bestAlbums = $db->executeQuery(<<<SQL
        SELECT album.id, album.name, album.cover, notes.average
        FROM album
        JOIN (
            SELECT album_id, AVG(note) AS average
            FROM song
            GROUP BY album_id
        ) AS notes ON notes.album_id = album.id
        ORDER BY notes.average DESC
        LIMIT 5
    SQL);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des meilleurs albums");
}

// HTML du Top trending (artistes)
$topArtistsHtml = "";
foreach ($topArtists as $artist) {
    $id    = (int) $artist["id"];
    $name  = htmlspecialchars($artist["name"]);
    $cover = htmlspecialchars($artist["cover"]);

    $topArtistsHtml .= <<<HTML
        <li>
            <a href="artist.php?id=$id">
                <img src="$cover" alt="$name" style="border-radius:50%;">
                <p>$name</p>
            </a>
        </li>
    HTML;
}

// HTML des Top sorties (albums récents)
$recentAlbumsHtml = "";
foreach ($recentAlbums as $album) {
    $id    = (int) $album["id"];
    $name  = htmlspecialchars($album["name"]);
    $cover = htmlspecialchars($album["cover"]);

    $recentAlbumsHtml .= <<<HTML
        <li>
            <a href="album.php?id=$id">
                <img src="$cover" alt="$name">
                <p>$name</p>
            </a>
        </li>
    HTML;
}

// HTML des Top albums (mieux notés)
$bestAlbumsHtml = "";
foreach ($bestAlbums as $album) {
    $id      = (int) $album["id"];
    $name    = htmlspecialchars($album["name"]);
    $cover   = htmlspecialchars($album["cover"]);
    $average = number_format((float) $album["average"], 1);

    $bestAlbumsHtml .= <<<HTML
        <li>
            <a href="album.php?id=$id">
                <img src="$cover" alt="$name">
                <p>$name</p>
            </a>
            <p>★ $average</p>
        </li>
    HTML;
}

$html = <<<HTML
<style>
    .card-list { display: flex; flex-wrap: wrap; gap: 20px; list-style: none; padding: 0; }
    .card-list li { width: 150px; text-align: center; }
    .card-list img { width: 150px; height: 150px; object-fit: cover; }
</style>

<img src="img/banniere.jpg" alt="Lowify" class="banniere">
<div class="container mt-2">
        

    <form action="search.php" method="get" class="mb-4">
        <input type="text" name="query" placeholder="Artiste, album ou chanson">
        <button type="submit">Rechercher</button>
    </form>

    <h2>Top trending</h2>
    <ul class="card-list">$topArtistsHtml</ul>

    <h2>Top sorties</h2>
    <ul class="card-list">$recentAlbumsHtml</ul>

    <h2>Top albums</h2>
    <ul class="card-list">$bestAlbumsHtml</ul>

    <p><a href="artists.php">Voir tous les artistes</a></p>
</div>
HTML;

echo (new HTMLPage("Lowify - Accueil"))
    ->setupBootstrap()
    ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();