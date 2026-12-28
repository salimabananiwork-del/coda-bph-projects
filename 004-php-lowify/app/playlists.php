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

try {
    $db = new DatabaseManager(
        dsn: "mysql:host=mysql;dbname=lowify;charset=utf8mb4",
        username: "lowify",
        password: "lowifypassword"
    );
} catch (PDOException $e) {
    handleError("Erreur de connexion à la base de données");
}

// Mes playlists, avec le nombre de chansons et la durée totale
$playlists = $db->executeQuery(<<<SQL
    SELECT playlist.id, playlist.name,
           COUNT(playlist_song.song_id) AS nb_songs,
           COALESCE(SUM(song.duration), 0) AS total
    FROM playlist
    LEFT JOIN playlist_song ON playlist_song.playlist_id = playlist.id
    LEFT JOIN song ON song.id = playlist_song.song_id
    WHERE playlist.user_id = :user_id
    GROUP BY playlist.id, playlist.name
    ORDER BY playlist.id DESC
SQL, ["user_id" => $_SESSION["user_id"]]);

$playlistsHtml = "";
if (empty($playlists)) {
    $playlistsHtml = "<p>Tu n'as encore aucune playlist.</p>";
} else {
    foreach ($playlists as $playlist) {
        $id = (int) $playlist["id"];
        $name = htmlspecialchars($playlist["name"]);
        $nb = (int) $playlist["nb_songs"];
        $duree = formatLongDuration((int) $playlist["total"]);
        $playlistsHtml .= <<<HTML
            <li><a href="playlist.php?id=$id">$name</a> - $nb chanson(s) - $duree</li>
        HTML;
    }
    $playlistsHtml = "<ul>$playlistsHtml</ul>";
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Mes playlists</h1>
    <form action="create_playlist.php" method="post">
        <input type="text" name="name" placeholder="Nom de la playlist" required>
        <button type="submit">Créer</button>
    </form>
    $playlistsHtml
</div>
HTML;

echo (new HTMLPage("Lowify - Mes playlists"))
    ->addStylesheet("css/style.css")
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();