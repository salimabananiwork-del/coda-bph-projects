<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

// On lit ce que la personne a tapé, sans les espaces autour
$query = trim($_GET["query"] ?? "");

// Si la recherche est vide, retour à l'accueil
if ($query === "") {
    header("Location: index.php");
    exit;
}

// Connexion à la base
$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

// Le texte recherché entouré de %, pour trouver un morceau de nom
$like = "%" . $query . "%";

// Recherche des artistes
$artists = [];
try {
    $artists = $db->executeQuery(<<<SQL
        SELECT id, name, cover
        FROM artist
        WHERE MATCH(name) AGAINST(:search IN NATURAL LANGUAGE MODE)
           OR name LIKE :like
    SQL, ["search" => $query, "like" => $like]);
} catch (PDOException $e) {
    handleError("Erreur lors de la recherche des artistes");
}

// Recherche des albums, avec le nom de leur artiste
$albums = [];
try {
    $albums = $db->executeQuery(<<<SQL
        SELECT album.id, album.name, album.cover, album.release_date,
               artist.name AS artist_name
        FROM album
        JOIN artist ON album.artist_id = artist.id
        WHERE MATCH(album.name) AGAINST(:search IN NATURAL LANGUAGE MODE)
           OR album.name LIKE :like
    SQL, ["search" => $query, "like" => $like]);
} catch (PDOException $e) {
    handleError("Erreur lors de la recherche des albums");
}

// Recherche des chansons, avec leur album et leur artiste
$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
            SELECT song.id, song.name, song.duration, song.note,
               album.id AS album_id, album.name AS album_name,
               artist.id AS artist_id, artist.name AS artist_name
        FROM song
        JOIN album ON song.album_id = album.id
        JOIN artist ON song.artist_id = artist.id
        WHERE MATCH(song.name) AGAINST(:search IN NATURAL LANGUAGE MODE)
           OR song.name LIKE :like
    SQL, ["search" => $query, "like" => $like]);
} catch (PDOException $e) {
    handleError("Erreur lors de la recherche des chansons");
}

// HTML des artistes
if (empty($artists)) {
    $artistsHtml = "<p>Aucun artiste trouvé.</p>";
} else {
    $items = "";
    foreach ($artists as $artist) {
        $id    = (int) $artist["id"];
        $name  = htmlspecialchars($artist["name"]);
        $cover = htmlspecialchars($artist["cover"]);
        $items .= <<<HTML
            <li>
                <a href="artist.php?id=$id">
                    <img src="$cover" alt="$name" style="border-radius:50%;">
                    <p>$name</p>
                </a>
            </li>
        HTML;
    }
    $artistsHtml = "<ul class=\"card-list\">$items</ul>";
}

// HTML des albums
if (empty($albums)) {
    $albumsHtml = "<p>Aucun album trouvé.</p>";
} else {
    $items = "";
    foreach ($albums as $album) {
        $id         = (int) $album["id"];
        $name       = htmlspecialchars($album["name"]);
        $cover      = htmlspecialchars($album["cover"]);
        $year       = substr($album["release_date"], 0, 4);
        $artistName = htmlspecialchars($album["artist_name"]);
        $items .= <<<HTML
            <li>
                <a href="album.php?id=$id">
                    <img src="$cover" alt="$name">
                    <p>$name</p>
                </a>
                <p>$artistName · $year</p>
            </li>
        HTML;
    }
    $albumsHtml = "<ul class=\"card-list\">$items</ul>";
}

// HTML des chansons
if (empty($songs)) {
    $songsHtml = "<p>Aucune chanson trouvée.</p>";
} else {
    $items = "";
    foreach ($songs as $song) {
        $name       = htmlspecialchars($song["name"]);
        $duration   = formatDuration((int) $song["duration"]);
        $note       = number_format((float) $song["note"], 1);
        $albumId    = (int) $song["album_id"];
        $albumName  = htmlspecialchars($song["album_name"]);
        $artistId   = (int) $song["artist_id"];
        $artistName = htmlspecialchars($song["artist_name"]);
                $songId = (int) $song["id"];
        $items .= <<<HTML
            <li style="display:flex; gap:15px; margin-bottom:10px;">
                <span style="flex:1;">$name</span>
                <a href="album.php?id=$albumId">$albumName</a>
                <a href="artist.php?id=$artistId">$artistName</a>
                <span>$duration</span>
                <span>★ $note</span>
                <a href="add_to_playlist.php?song_id=$songId">Ajouter à une playlist</a>
            </li>
        HTML;
    }
    $songsHtml = "<ul style=\"list-style:none; padding:0;\">$items</ul>";
}

// La recherche, protégée avant d'être affichée
$safeQuery = htmlspecialchars($query);

$html = <<<HTML
<style>
    .card-list { display: flex; flex-wrap: wrap; gap: 20px; list-style: none; padding: 0; }
    .card-list li { width: 150px; text-align: center; }
    .card-list img { width: 150px; height: 150px; object-fit: cover; }
</style>

<div class="container mt-2">
    <p><a href="index.php">← Retour à l'accueil</a></p>
    <h1>Résultats pour « $safeQuery »</h1>

    <h2>Artistes</h2>
    $artistsHtml

    <h2>Albums</h2>
    $albumsHtml

    <h2>Chansons</h2>
    $songsHtml
</div>
HTML;

echo (new HTMLPage("Lowify - Recherche"))
    ->setupBootstrap()
    ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();
