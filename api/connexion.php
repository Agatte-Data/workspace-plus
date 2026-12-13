<?php
require __DIR__ . '/securite.php';
verifierJeton();

$email = trim($_POST['email'] ?? '');
$motDePasse = $_POST['mot_de_passe'] ?? '';

// Requête préparée : la saisie n'est jamais collée dans le SQL
$requete = $pdo->prepare('SELECT * FROM utilisateur WHERE email = ?');
$requete->execute([$email]);
$compte = $requete->fetch();

if (!$compte || !password_verify($motDePasse, $compte['mot_de_passe_hash']) || !$compte['actif']) {
    $_SESSION['erreur'] = 'E-mail ou mot de passe incorrect.';
    header('Location: ../public/index.php');
    exit;
}

session_regenerate_id(true); // nouvel identifiant de session après connexion
$_SESSION['id'] = $compte['id'];

$pages = [
    'Demandeur' => 'demandeur.php',
    'Gestionnaire' => 'gestionnaire.php',
    'Administrateur' => 'administrateur.php',
];
header('Location: ../public/' . $pages[$compte['role']]);