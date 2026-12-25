<?php
session_start();

require_once "inc/page.inc.php";
require_once "inc/database.inc.php";
require_once "inc/utils.inc.php";
require_once "inc/nav.inc.php";

// Déjà connecté ? Pas besoin de s'inscrire, retour à l'accueil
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

$email  = "";
$errors = [];

// Le formulaire a été envoyé
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm"] ?? "";

    // 1. E-mail valide ?
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = "L'adresse e-mail n'est pas valide.";
    }

    // 2. Les deux mots de passe sont identiques ?
    if ($password !== $confirm) {
        $errors[] = "Les deux mots de passe ne sont pas identiques.";
    }

    // 3. Mot de passe assez solide ?
    $errors = array_merge($errors, validatePassword($password));

    // 4. E-mail déjà utilisé ?
    $existing = [];
    try {
        $existing = $db->executeQuery(<<<SQL
            SELECT id
            FROM `user`
            WHERE email = :email
        SQL, ["email" => $email]);
    } catch (PDOException $e) {
        handleError("Erreur lors de la vérification de l'e-mail");
    }
    if (!empty($existing)) {
        $errors[] = "Un compte existe déjà avec cet e-mail.";
    }

    // 5. Aucune erreur : on crée le compte
    if (empty($errors)) {
        try {
            $db->executeUpdate(<<<SQL
                INSERT INTO `user` (email, password)
                VALUES (:email, :password)
            SQL, [
                "email"    => $email,
                "password" => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $e) {
            handleError("Erreur lors de la création du compte");
        }
        header("Location: login.php?registered=1");
        exit;
    }
}

// Liste des erreurs à afficher
$errorsHtml = "";
if (!empty($errors)) {
    $items = "";
    foreach ($errors as $error) {
        $items .= "<li>" . htmlspecialchars($error) . "</li>";
    }
    $errorsHtml = "<ul style=\"color:#ff6b6b;\">$items</ul>";
}

// L'e-mail tapé, protégé, pour le remettre dans le champ
$safeEmail = htmlspecialchars($email);

$html = <<<HTML
<div class="container mt-2">
    <p><a href="index.php">← Retour à l'accueil</a></p>
    <h1>Inscription</h1>

    $errorsHtml

    <form action="register.php" method="post">
        <p>
            <label for="email">E-mail</label><br>
            <input type="email" id="email" name="email" value="$safeEmail" required>
        </p>
        <p>
            <label for="password">Mot de passe</label><br>
            <input type="password" id="password" name="password" required>
        </p>
        <p>
            <label for="confirm">Confirmer le mot de passe</label><br>
            <input type="password" id="confirm" name="confirm" required>
        </p>
        <button type="submit">Créer mon compte</button>
    </form>
</div>
HTML;

echo (new HTMLPage("Lowify - Inscription"))
    ->setupBootstrap()
    ->addStylesheet("css/style.css")
    ->setupNavigationTransition()
    ->addContent(renderNavbar())
    ->addContent($html)
    ->render();