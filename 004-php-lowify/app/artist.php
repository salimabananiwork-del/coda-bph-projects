<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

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
$biography = htmlspecialchars($artist["biography"]);  $topSongs = [];

$cover     = htmlspecialchars($artist["cover"]);
$listeners = $listeners = formatListeners((int) $artist["monthly_listeners"]);
try {
    $topSongs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration, song.note, album.cover
        FROM song
        JOIN album ON song.album_id = album.id
        WHERE song.artist_id = :id
        ORDER BY song.note DESC
        LIMIT 5
    SQL, ["id" => $id]);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des titres");
}

$topSongsHtml = "";
foreach ($topSongs as $song) {
    $songName  = htmlspecialchars($song["name"]);
    $songCover = htmlspecialchars($song["cover"]);
    $duration  = formatDuration((int) $song["duration"]);
    $note      = number_format((float) $song["note"], 1);
    $songId    = (int) $song["id"];
    $topSongsHtml .= <<<HTML
        <li style="display:flex; align-items:center; gap:15px; margin-bottom:10px;">
            <img src="$songCover" alt="$songName" style="width:50px; height:50px; object-fit:cover;">
            <span style="flex:1;">$songName</span>
            <span>$duration</span>
            <span>★ $note</span>
            <a href="add_to_playlist.php?song_id=$songId">Ajouter à une playlist</a>
        </li>
    HTML;
} $albums = [];
try {
    $albums = $db->executeQuery(<<<SQL
        SELECT id, name, cover, release_date
        FROM album
        WHERE artist_id = :id
        ORDER BY release_date DESC
    SQL, ["id" => $id]);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des albums");
}$albumsHtml = "";
foreach ($albums as $album) {
    $albumId    = (int) $album["id"];
    $albumName  = htmlspecialchars($album["name"]);
    $albumCover = htmlspecialchars($album["cover"]);
    $albumYear  = substr($album["release_date"], 0, 4);

    $albumsHtml .= <<<HTML
        <li style="text-align:center; width:150px;">
            <a href="album.php?id=$albumId">
                <img src="$albumCover" alt="$albumName" style="width:150px; height:150px; object-fit:cover;">
                <p>$albumName</p>
            </a>
            <p>$albumYear</p>
        </li>
    HTML;
}

$html = <<<HTML
<div class="container mt-2">
    <img src="$cover" alt="$name" style="width:200px; height:200px; object-fit:cover; border-radius:50%;">
    <h1>$name</h1>
    <p>$listeners auditeurs mensuels</p>
    <p>$biography</p>
    <h2>Top titres</h2>
<ol style="list-style:none; padding:0;">
    $topSongsHtml
</ol> 
<h2>Albums</h2>
<ul style="display:flex; flex-wrap:wrap; gap:20px; list-style:none; padding:0;">
    $albumsHtml
</ul>

</div>
HTML;

echo (new HTMLPage("Lowify - $name"))
    ->setupBootstrap()
        ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();

