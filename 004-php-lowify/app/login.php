<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

// Déjà connecté ? Retour à l'accueil
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$db = null;
try {
    $db = new DatabaseManager("mysql:host=mysql;dbname=lowify;charset=utf8mb4", "lowify", "lowifypassword");
} catch (PDOException $e) {
    handleError("Impossible de se connecter à la base de données");
}

$email      = "";
$error      = "";
$registered = ($_GET["registered"] ?? "") === "1";

// Le formulaire a été envoyé
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // On cherche le compte qui a cet e-mail
    $users = [];
    try {
        $users = $db->executeQuery(<<<SQL
            SELECT id, email, password
            FROM `user`
            WHERE email = :email
        SQL, ["email" => $email]);
    } catch (PDOException $e) {
        handleError("Erreur lors de la connexion");
    }

    // Le compte existe ET le mot de passe est bon ?
    if (!empty($users) && password_verify($password, $users[0]["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"]    = (int) $users[0]["id"];
        $_SESSION["user_email"] = $users[0]["email"];
        header("Location: index.php");
        exit;
    }

    // Sinon, toujours le même message
    $error = "E-mail ou mot de passe incorrect";
}

// Message après une inscription réussie
$messageHtml = "";
if ($registered) {
    $messageHtml = "<p style=\"color:#7ddc7d;\">Votre compte a été créé, vous pouvez vous connecter</p>";
}

// Message d'erreur si la connexion a échoué
$errorHtml = "";
if ($error !== "") {
    $errorHtml = "<p style=\"color:#ff6b6b;\">" . htmlspecialchars($error) . "</p>";
}

// L'e-mail tapé, protégé, pour le remettre dans le champ
$safeEmail = htmlspecialchars($email);

$html = <<<HTML
<div class="container mt-2">
    <p><a href="index.php">← Retour à l'accueil</a></p>
    <h1>Connexion</h1>

    $messageHtml
    $errorHtml

    <form action="login.php" method="post">
        <p>
            <label for="email">E-mail</label><br>
            <input type="email" id="email" name="email" value="$safeEmail" required>
        </p>
        <p>
            <label for="password">Mot de passe</label><br>
            <input type="password" id="password" name="password" required>
        </p>
        <button type="submit">Se connecter</button>
    </form>

    <p>Pas encore de compte ? <a href="register.php">Inscris-toi</a></p>
</div>
HTML;

echo (new HTMLPage("Lowify - Connexion"))
    ->setupBootstrap()
    ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();