<?php

// ===== LA FONCTION =====
// Elle fabrique les lignes <option> de 8 à 42
function generateSelectOptions(int $selected = 10): string
{
    $options = "";

    for ($i = 8; $i <= 42; $i++) {
        $isSelected = ($i === $selected) ? 'selected' : '';
        $options .= "<option value=\"{$i}\" {$isSelected}>{$i}</option>";
    }

    return $options;

}

// Retourne un caractère au hasard de la chaîne donnée
function generateRandomCharacter(string $characters): string
{
    $randomIndex = random_int(0, strlen($characters) - 1);
   return $characters[$randomIndex];
}
   
// Mélange les caractères d'une chaîne (comme un jeu de cartes)
function shuffleString(string $text): string
{
    // On découpe le texte en une liste de caractères
    $characters = str_split($text);

    // On part de la fin, et on échange chaque carte avec une carte au hasard
    for ($i = count($characters) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);

        // On échange les cartes $i et $j
        $temp = $characters[$i];
        $characters[$i] = $characters[$j];
        $characters[$j] = $temp;
    }

    // On recolle les caractères en un seul texte
    return implode('', $characters);
}
// Fabrique un mot de passe
function generatePassword(int $length, string $upper, string $lower, string $digits, string $symbols): string
{
   // 1. On pose les bocaux des cases cochées
    $sequences = [];
    if ($upper === "1") {
        $sequences[] = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    }
    if ($lower === "1") {
        $sequences[] = 'abcdefghijklmnopqrstuvwxyz';
    }
    if ($digits === "1") {
        $sequences[] = '0123456789';
    }
    if ($symbols === "1") {
        $sequences[] = '!@#$%^&*()-_=+[]{};:,.<>?';
    }

    $password = "";

    // 2. Un caractère de chaque bocal
    foreach ($sequences as $sequence) {
        $password .= generateRandomCharacter($sequence);
    }

    // 3. On complète jusqu'à la bonne taille
    $remaining = $length - count($sequences);
    for ($i = 1; $i <= $remaining; $i++) {
        $randomSequence = $sequences[random_int(0, count($sequences) - 1)];
        $password .= generateRandomCharacter($randomSequence);
    }
    // 4. On mélange
    $password = shuffleString($password);
    return $password;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formUpperCase = $_POST['uppercase'] ?? '0';
    $formLowerCase = $_POST['lowercase'] ?? '0';
    $formDigits    = $_POST['digits'] ?? '0';
    $formSymbols   = $_POST['symbols'] ?? '0';
    $formLength    = (int) ($_POST['length'] ?? 10);
} else {
    $formUpperCase = '1';
    $formLowerCase = '1';
    $formDigits    = '1';
    $formSymbols   = '1';
    $formLength    = 10;
}

if ($formLength < 8 || $formLength > 42) {
    $formLength = 10;
}
$isUpperCaseChecked = $formUpperCase === "1" ? 'checked' : '';
$isLowerCaseChecked = $formLowerCase === "1" ? 'checked' : '';
$isDigitsChecked    = $formDigits === "1" ? 'checked' : '';
$isSymbolsChecked   = $formSymbols === "1" ? 'checked' : '';

// ===== ON GÉNÈRE LE MOT DE PASSE =====
if ($formUpperCase === "0" && $formLowerCase === "0" && $formDigits === "0" && $formSymbols === "0") {
    // Aucune case cochée : on ne génère rien
    $passwordDisplay = "Cochez au moins un type de caractère.";
} else {
    $password = generatePassword($formLength, $formUpperCase, $formLowerCase, $formDigits, $formSymbols);
    // On échappe le mot de passe avant de l'afficher
    $passwordDisplay = htmlspecialchars($password);
}

// ===== ON UTILISE LA FONCTION =====
$options = generateSelectOptions($formLength);

// ===== ON AFFICHE LA PAGE =====
echo <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Générateur de mots de passe</title>

    <style>
    body {
    
        font-family: Arial, sans-serif;
        font-size: 18px;
        max-width: 500px;
        margin: 40px auto;
    }
</style>
</head>
<body>
    <h1>Générateur de mots de passe</h1>

        <p>Mot de passe : <strong>{$passwordDisplay}</strong></p>
        

    <form method="POST" action="/">
    <label><input type="checkbox" name="uppercase" value="1" {$isUpperCaseChecked}> Majuscules</label><br>
    <label><input type="checkbox" name="lowercase" value="1" {$isLowerCaseChecked}> Minuscules</label><br>
    <label><input type="checkbox" name="digits" value="1" {$isDigitsChecked}> Chiffres</label><br>
    <label><input type="checkbox" name="symbols" value="1" {$isSymbolsChecked}> Symboles</label><br>


    <label>Taille :
        <select name="length">
            {$options}
        </select>
    </label><br>

    <button type="submit">Générer</button>
  </form>
</body>
</html>
HTML;