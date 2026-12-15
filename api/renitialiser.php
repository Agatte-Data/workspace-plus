<?php
require __DIR__ . '/securite.php';
verifierJeton();

function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? $_POST[$nom] : '';
}
$cle = lire('cle');
$motDePasse = lire('mot_de_passe');

$requete = $pdo->prepare('SELECT utilisateur_id FROM reinitialisation
    WHERE cle_hash = ? AND utilisee = 0 AND expire_le > NOW()');
$requete->execute([hash('sha256', $cle)]);
$utilisateurId = $requete->fetchColumn();

$erreur = '';
if (strlen($motDePasse) < 8) {
    $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
} elseif ($motDePasse !== lire('confirmation')) {
    $erreur = 'Les deux mots de passe sont différents.';
}
if (!$utilisateurId || $erreur) {
    $_SESSION['erreur'] = $erreur;
    header('Location: ../public/reinitialiser.php?cle=' . urlencode($cle));
    exit;
}

// Les deux écritures réussissent ensemble, ou pas du tout
$pdo->beginTransaction();
$pdo->prepare('UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?')
    ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $utilisateurId]);
$pdo->prepare('UPDATE reinitialisation SET utilisee = 1 WHERE utilisateur_id = ?')
    ->execute([$utilisateurId]);
$pdo->commit();

$_SESSION['succes'] = 'Mot de passe modifié. Vous pouvez vous connecter.';
header('Location: ../public/index.php');