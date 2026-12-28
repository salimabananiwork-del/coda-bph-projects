<?php
session_start();

require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";

// 1. Ouvert sans formulaire (en GET) : retour à l'accueil, on ne touche à rien
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// 2. Pas connecté : direction la page de connexion
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
$userId = (int) $_SESSION["user_id"];

// 3. Le numéro de la chanson, envoyé par le formulaire
$songId = filter_var($_POST["song_id"] ?? null, FILTER_VALIDATE_INT);
if ($songId === false || $songId === null) {
    handleError("Chanson non trouvée");
}

$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

try {
    // 4. La chanson existe ?
    $songs = $db->executeQuery(<<<SQL
        SELECT id
        FROM song
        WHERE id = :id
    SQL, ["id" => $songId]);

    if (empty($songs)) {
        handleError("Chanson non trouvée");
    }

    // 5. Déjà likée par cet utilisateur ?
    $likes = $db->executeQuery(<<<SQL
        SELECT song_id
        FROM song_like
        WHERE user_id = :user_id
          AND song_id = :song_id
    SQL, ["user_id" => $userId, "song_id" => $songId]);

    if (empty($likes)) {
        // Pas encore likée : on ajoute le like
        $db->executeUpdate(<<<SQL
            INSERT INTO song_like (user_id, song_id)
            VALUES (:user_id, :song_id)
        SQL, ["user_id" => $userId, "song_id" => $songId]);
    } else {
        // Déjà likée : on retire le like
        $db->executeUpdate(<<<SQL
            DELETE FROM song_like
            WHERE user_id = :user_id
              AND song_id = :song_id
        SQL, ["user_id" => $userId, "song_id" => $songId]);
    }
} catch (PDOException $e) {
    handleError("Erreur lors du like");
}

// 6. Retour à la page d'où on vient (ou l'accueil par défaut)
$back = $_SERVER["HTTP_REFERER"] ?? "index.php";
header("Location: " . $back);
exit;