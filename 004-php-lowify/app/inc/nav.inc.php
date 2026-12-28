<?php

/**
 * Fabrique la barre de navigation, selon que l'utilisateur est connecté ou non.
 *
 * @return string Le HTML de la barre.
 */
function renderNavbar(): string
{
    if (isset($_SESSION["user_id"])) {
    // Connecté : son e-mail et un lien de déconnexion
        $email = htmlspecialchars($_SESSION["user_email"]);
        $links = <<<HTML
            <a href="liked_songs.php">Titres likés</a>
            <a href="playlists.php">Playlists</a>
            <span>$email</span>
            <a href="logout.php">Déconnexion</a>
        HTML;
    } else {
        // Pas connecté : connexion et inscription
        $links = <<<HTML
            <a href="login.php">Connexion</a>
            <a href="register.php">Inscription</a>
        HTML;
    }

    return <<<HTML
        <nav style="display:flex; justify-content:space-between; align-items:center; padding:10px 20px; border-bottom:1px solid #ffd60a;">
            <a href="index.php"><strong>LOWIFY</strong></a>
            <div style="display:flex; gap:20px; align-items:center;">$links</div>
        </nav>
    HTML;
}