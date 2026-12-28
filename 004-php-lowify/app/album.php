<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

$id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    handleError("Identifiant d'album invalide");
}

$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

$albumInfos = [];
try {
    $albumInfos = $db->executeQuery(<<<SQL
        SELECT album.name, album.cover, album.release_date,
               artist.id AS artist_id, artist.name AS artist_name
        FROM album
        JOIN artist ON album.artist_id = artist.id
        WHERE album.id = :id
    SQL, ["id" => $id]);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération de l'album");
}

if (empty($albumInfos)) {
    handleError("Album non trouvé");
}

$album = $albumInfos[0];

$name       = htmlspecialchars($album["name"]);
$cover      = htmlspecialchars($album["cover"]);
$date       = date("d/m/Y", strtotime($album["release_date"]));
$artistId   = (int) $album["artist_id"];
$artistName = htmlspecialchars($album["artist_name"]);

$songs = [];
try {
    $songs = $db->executeQuery(<<<SQL
        SELECT id,name, duration, note
        FROM song
        WHERE album_id = :id
        ORDER BY id
    SQL, ["id" => $id]);
} catch (PDOException $e) {
    handleError("Erreur lors de la récupération des titres");
}

// Les chansons likées par l'utilisateur connecté
$likedIds = [];
if (isset($_SESSION["user_id"])) {
    try {
        $likes = $db->executeQuery(<<<SQL
            SELECT song_id
            FROM song_like
            WHERE user_id = :user_id
        SQL, ["user_id" => (int) $_SESSION["user_id"]]);
        $likedIds = array_column($likes, "song_id");
    } catch (PDOException $e) {
        handleError("Erreur lors de la récupération des likes");
    }
}

$songsHtml = "";
foreach ($songs as $song) {
    $songName = htmlspecialchars($song["name"]);
    $duration = formatDuration((int) $song["duration"]);
    $note     = number_format((float) $song["note"], 1);
            $songId = (int) $song["id"];
        $likeButton = "";
        if (isset($_SESSION["user_id"])) {
            $likeLabel = in_array($songId, $likedIds) ? "Ne plus liker" : "Liker";
            $likeButton = <<<HTML
                <form action="like_song.php" method="post">
                    <input type="hidden" name="song_id" value="$songId">
                    <button type="submit">$likeLabel</button>
                </form>
            HTML;
        }
        $songId     = (int) $song["id"];
    $likeButton = "";
    if (isset($_SESSION["user_id"])) {
        $likeLabel  = in_array($songId, $likedIds) ? "Ne plus liker" : "Liker";
        $likeButton = <<<HTML
            <form action="like_song.php" method="post">
                <input type="hidden" name="song_id" value="$songId">
                <button type="submit">$likeLabel</button>
            </form>
        HTML;
    }

    $songsHtml .= <<<HTML
        <li style="display:flex; gap:15px; margin-bottom:10px;">
            <span style="flex:1;">$songName</span>
            <span>$duration</span>
            <span>★ $note</span>
            $likeButton
        </li>
    HTML;
}

$html = <<<HTML
<div class="container mt-2">
    <img src="$cover" alt="$name" style="width:200px; height:200px; object-fit:cover;">
    <h1>$name</h1>
    <p><a href="artist.php?id=$artistId">$artistName</a></p>
    <p>Sorti le $date</p>
    <h2>Titres</h2>
    <ol style="padding:0; list-style:none;">
        $songsHtml
    </ol>
</div>
HTML;

echo (new HTMLPage("Lowify - $name"))
    ->setupBootstrap()
        ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();