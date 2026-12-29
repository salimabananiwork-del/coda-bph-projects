<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

// 1. Page réservée aux personnes connectées
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
$userId = (int) $_SESSION["user_id"];

$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

// 2. Les chansons likées, avec leur album et leur artiste
$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT song.id, song.name, song.duration,
               album.id AS album_id, album.name AS album_name,
               artist.id AS artist_id, artist.name AS artist_name
        FROM song_like
        JOIN song ON song_like.song_id = song.id
        JOIN album ON song.album_id = album.id
        JOIN artist ON song.artist_id = artist.id
        WHERE song_like.user_id = :user_id
        ORDER BY song_like.liked_at DESC
    SQL, ["user_id" => $userId]);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des titres likés");
}

// 3. Le HTML de chaque chanson
if (empty($songs)) {
    $songsHtml = "<p>Tu n'as encore liké aucune chanson.</p>";
} else {
    $items = "";
    foreach ($songs as $song) {
        $songId     = (int) $song["id"];
        $songName   = htmlspecialchars($song["name"]);
        $duration   = formatDuration((int) $song["duration"]);
        $albumId    = (int) $song["album_id"];
        $albumName  = htmlspecialchars($song["album_name"]);
        $artistId   = (int) $song["artist_id"];
        $artistName = htmlspecialchars($song["artist_name"]);

        $items .= <<<HTML
            <li style="display:flex; align-items:center; gap:15px; margin-bottom:10px;">
                <span style="flex:1;">$songName</span>
                <a href="artist.php?id=$artistId">$artistName</a>
                <a href="album.php?id=$albumId">$albumName</a>
                <span>$duration</span>
                <form action="like_song.php" method="post">
                    <input type="hidden" name="song_id" value="$songId">
                    <button type="submit">Ne plus liker</button>
                </form>
                <a href="add_to_playlist.php?song_id=$songId">Ajouter à une playlist</a>
            </li>
        HTML;
    }
    $songsHtml = "<ul style=\"list-style:none; padding:0;\">$items</ul>";
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Titres likés</h1>
    $songsHtml
</div>
HTML;

echo (new HTMLPage("Lowify - Titres likés"))
    ->setupBootstrap()
    ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();