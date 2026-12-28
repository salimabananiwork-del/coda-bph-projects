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

// Le nom de la playlist
$name = trim($_POST["name"] ?? "");
if ($name === "" || strlen($name) > 255) {
    handleError("Nom de playlist invalide");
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

// On crée la playlist pour l'utilisatrice connectée
$db->executeUpdate(<<<SQL
    INSERT INTO playlist (name, user_id) VALUES (:name, :user_id)
SQL, ["name" => $name, "user_id" => $_SESSION["user_id"]]);

header("Location: playlists.php");
exit;