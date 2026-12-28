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

$userId = $_SESSION["user_id"];

// La chanson : dans l'adresse (GET) ou dans le formulaire (POST)
$songId = filter_var($_GET["song_id"] ?? $_POST["song_id"] ?? null, FILTER_VALIDATE_INT);
if ($songId === false) {
    handleError("Chanson non trouvée");
}
$song = $db->executeQuery(<<<SQL
    SELECT id, name FROM song WHERE id = :id
SQL, ["id" => $songId]);
if (empty($song)) {
    handleError("Chanson non trouvée");
}
$songName = htmlspecialchars($song[0]["name"]);

// 2e passage : le formulaire a été envoyé (POST)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $playlistId = filter_var($_POST["playlist_id"] ?? null, FILTER_VALIDATE_INT);
    if ($playlistId === false) {
        handleError("Playlist non trouvée");
    }

    // La playlist doit être à moi
    $playlist = $db->executeQuery(<<<SQL
        SELECT id FROM playlist WHERE id = :id AND user_id = :user_id
    SQL, ["id" => $playlistId, "user_id" => $userId]);
    if (empty($playlist)) {
        handleError("Playlist non trouvée");
    }

    // La chanson est déjà dedans ?
    $already = $db->executeQuery(<<<SQL
        SELECT song_id FROM playlist_song
        WHERE playlist_id = :playlist_id AND song_id = :song_id
    SQL, ["playlist_id" => $playlistId, "song_id" => $songId]);
    if (!empty($already)) {
        handleError("Cette chanson est déjà dans la playlist");
    }

    // On l'ajoute
    $db->executeUpdate(<<<SQL
        INSERT INTO playlist_song (playlist_id, song_id) VALUES (:playlist_id, :song_id)
    SQL, ["playlist_id" => $playlistId, "song_id" => $songId]);

    header("Location: playlist.php?id=$playlistId");
    exit;
}

// 1er passage (GET) : on affiche le formulaire
$playlists = $db->executeQuery(<<<SQL
    SELECT id, name FROM playlist WHERE user_id = :user_id ORDER BY name
SQL, ["user_id" => $userId]);

if (empty($playlists)) {
    $formHtml = "<p>Tu n'as encore aucune playlist. <a href='playlists.php'>Crée-en une</a>.</p>";
} else {
    $options = "";
    foreach ($playlists as $p) {
        $pId = (int) $p["id"];
        $pName = htmlspecialchars($p["name"]);
        $options .= "<option value='$pId'>$pName</option>";
    }
    $formHtml = <<<HTML
        <form action="add_to_playlist.php" method="post">
            <input type="hidden" name="song_id" value="$songId">
            <select name="playlist_id">$options</select>
            <button type="submit">Ajouter</button>
        </form>
    HTML;
}

$html = <<<HTML
<div class="container mt-2">
    <h1>Ajouter « $songName » à une playlist</h1>
    $formHtml
</div>
HTML;

echo (new HTMLPage("Lowify - Ajouter à une playlist"))
    ->addStylesheet("css/style.css")
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();