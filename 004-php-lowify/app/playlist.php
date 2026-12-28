<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

// Page réservée aux connectés
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// L'id de la playlist dans l'adresse
$id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
if ($id === false) {
    handleError("Playlist non trouvée");
}

try {
    $db = new DatabaseManager(
        dsn: "mysql:host=mysql;dbname=lowify;charset=utf8mb4",
        username: "lowify",
        password: "lowifypassword"
    );
} catch (PDOException $e) {
    handleError("Erreur de connexion à la base de données");
}

// La playlist, seulement si elle est à moi
$playlist = $db->executeQuery(<<<SQL
    SELECT id, name FROM playlist
    WHERE id = :id AND user_id = :user_id
SQL, ["id" => $id, "user_id" => $_SESSION["user_id"]]);
if (empty($playlist)) {
    handleError("Playlist non trouvée");
}
$playlist = $playlist[0];
$name = htmlspecialchars($playlist["name"]);

// Ses chansons, dans l'ordre d'ajout
$songs = $db->executeQuery(<<<SQL
    SELECT song.id, song.name, song.duration, song.note,
           artist.id AS artist_id, artist.name AS artist_name
    FROM playlist_song
    JOIN song ON song.id = playlist_song.song_id
    JOIN album ON album.id = song.album_id
    JOIN artist ON artist.id = album.artist_id
    WHERE playlist_song.playlist_id = :id
    ORDER BY playlist_song.added_at
SQL, ["id" => $id]);

// Nombre et durée totale
$nb = count($songs);
$total = array_sum(array_column($songs, "duration"));
$duree = formatLongDuration((int) $total);

$songsHtml = "";
if (empty($songs)) {
    $songsHtml = "<p>Cette playlist est vide.</p>";
} else {
    foreach ($songs as $song) {
        $songName = htmlspecialchars($song["name"]);
        $artistId = (int) $song["artist_id"];
        $artistName = htmlspecialchars($song["artist_name"]);
        $songDuree = formatDuration((int) $song["duration"]);
        $note = $song["note"];
        $songId = (int) $song["id"];
        $songsHtml .= <<<HTML
            <li>$songName - <a href="artist.php?id=$artistId">$artistName</a> - $songDuree - ★ $note
                <form action="remove_from_playlist.php" method="post">
                    <input type="hidden" name="playlist_id" value="$id">
                    <input type="hidden" name="song_id" value="$songId">
                    <button type="submit">Retirer</button>
                </form>
            </li>
        HTML;
    }
    $songsHtml = "<ul>$songsHtml</ul>";
}

$html = <<<HTML
<div class="container mt-2">
    <h1>$name</h1>
    <p>$nb chanson(s) - $duree</p>
    $songsHtml
        <form action="delete_playlist.php" method="post">
        <input type="hidden" name="playlist_id" value="$id">
        <button type="submit">Supprimer la playlist</button>
    </form>
    <a href="playlists.php">Retour à mes playlists</a>
</div>
HTML;

echo (new HTMLPage("Lowify - $name"))
    ->addStylesheet("css/style.css")
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();