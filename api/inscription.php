<?php
require __DIR__ . '/securite.php';
verifierJeton();

function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? $_POST[$nom] : '';
}
function refuser(string $message): void {
    $_SESSION['erreur'] = $message;
    // On garde le nom et l'e-mail, jamais le mot de passe
    $_SESSION['saisie'] = ['nom' => lire('nom'), 'email' => lire('email')];
    header('Location: ../public/inscription.php');
    exit;
}

$nom = trim(lire('nom'));
$email = trim(lire('email'));
$motDePasse = lire('mot_de_passe');

if ($nom === '' || mb_strlen($nom) > 100) {
    refuser('Indiquez un nom de 100 caractères maximum.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    refuser('Adresse e-mail invalide.');
}
if (strlen($motDePasse) < 8) {
    refuser('Le mot de passe doit contenir au moins 8 caractères.');
}
if ($motDePasse !== lire('confirmation')) {
    refuser('Les deux mots de passe sont différents.');
}

try {
    // Le rôle est fixé ici : un visiteur ne peut pas se déclarer administrateur
    $requete = $pdo->prepare(
        "INSERT INTO utilisateur (nom, email, mot_de_passe_hash, role) VALUES (?, ?, ?, 'Demandeur')");
    $requete->execute([$nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    if ($e->getCode() !== '23000') {
        throw $e;
    }
    refuser('Cet e-mail est déjà utilisé.');
}

$_SESSION['succes'] = 'Compte créé. Vous pouvez vous connecter.';
header('Location: ../public/index.php');