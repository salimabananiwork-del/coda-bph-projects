<?php
// ===== 1. Variables =====
// les 3 coups possibles
$choices = ["pierre", "feuille", "ciseaux"];

// le choix du joueur, lu dans l'URL (?player=pierre), "" s'il n'y en a pas
$player = $_GET["player"] ?? "";

// ce qu'on affichera dans les zones
$playerText = "";
$ordinateur = "?";
$result = "";

// ===== 2. Les 3 cas possibles =====
if ("" === $player) {
    // cas 1 : pas encore de clic
    $playerText = "Fais ton choix !";
} elseif (false === in_array($player, $choices, true)) {
    // cas 2 : quelqu'un a tapé n'importe quoi dans l'URL
    $playerText = "Choix invalide";
} else {
    // cas 3 : choix valide → on l'affiche, et l'ordinateur joue au hasard
    $playerText = htmlspecialchars($player, ENT_QUOTES);
    $ordinateur = $choices[array_rand($choices)];

    // ===== 3. Le résultat (algorithme du prof) =====
    // par défaut on perd, puis on vérifie l'égalité et les 3 cas gagnants
    $result = "Perdu";
    if ($player === $ordinateur) {
        $result = "Égalité";
    } elseif (
        ($player === "pierre" && $ordinateur === "ciseaux") ||
        ($player === "feuille" && $ordinateur === "pierre") ||
        ($player === "ciseaux" && $ordinateur === "feuille")
    ) {
        $result = "Gagné";
    }
}

// ===== 4. Affichage =====
$html = <<<HTML
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chifoumi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="container text-center mt-5">
    <h1>Jeu Pierre, Feuille, Ciseaux</h1>

    <div class="row my-4">
      <div class="col">
        <h2 class="h5">Toi</h2>
        <p>{$playerText}</p>
      </div>
      <div class="col">
        <h2 class="h5">Ordinateur</h2>
        <p>{$ordinateur}</p>
      </div>
    </div>

    <p class="fs-3">{$result}</p>

    <a href="?player=pierre" class="btn btn-primary">Pierre</a>
    <a href="?player=feuille" class="btn btn-primary">Feuille</a>
    <a href="?player=ciseaux" class="btn btn-primary">Ciseaux</a>

    <div class="mt-4">
      <a href="/" class="btn btn-secondary">Réinitialiser</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
HTML;

echo $html;