<?php
session_start();

require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";

// Seulement en POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Seulement si connectée
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$playlistId = filter_var($_POST["playlist_id"] ?? null, FILTER_VALIDATE_INT);
if ($playlistId === false) {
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

// La playlist doit être à moi
$playlist = $db->executeQuery(<<<SQL
    SELECT id FROM playlist WHERE id = :id AND user_id = :user_id
SQL, ["id" => $playlistId, "user_id" => $_SESSION["user_id"]]);
if (empty($playlist)) {
    handleError("Playlist non trouvée");
}

// 1) On vide d'abord ses chansons
$db->executeUpdate(<<<SQL
    DELETE FROM playlist_song WHERE playlist_id = :id
SQL, ["id" => $playlistId]);

// 2) Puis on supprime la playlist
$db->executeUpdate(<<<SQL
    DELETE FROM playlist WHERE id = :id
SQL, ["id" => $playlistId]);

header("Location: playlists.php");
exit;