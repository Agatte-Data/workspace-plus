<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Administrateur');
verifierJeton();

function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? trim($_POST[$nom]) : '';
}
function retour(string $cle, string $message): void {
    $_SESSION[$cle] = $message;
    header('Location: ../public/administrateur.php');
    exit;
}

$action = lire('action');
$id = filter_var(lire('id'), FILTER_VALIDATE_INT);

// Activer ou désactiver un compte
if ($action === 'basculer') {
    if ($id === $compte['id']) {
        retour('erreur', 'Vous ne pouvez pas désactiver votre propre compte.');
    }
    $pdo->prepare('UPDATE utilisateur SET actif = NOT actif WHERE id = ?')->execute([$id]);
    retour('succes', 'État du compte modifié.');
}

if (!in_array($action, ['ajouter', 'modifier'], true)) {
    retour('erreur', 'Action inconnue.');
}
$nom = lire('nom');
$email = lire('email');
$role = lire('role');
$motDePasse = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';

if ($nom === '' || mb_strlen($nom) > 100) {
    retour('erreur', 'Indiquez un nom de 100 caractères maximum.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    retour('erreur', 'Adresse e-mail invalide.');
}
if (!in_array($role, ['Demandeur', 'Gestionnaire', 'Administrateur'], true)) {
    retour('erreur', 'Rôle invalide.');
}
// Obligatoire à la création ; facultatif en modification (vide = inchangé)
if (($action === 'ajouter' || $motDePasse !== '') && strlen($motDePasse) < 8) {
    retour('erreur', 'Le mot de passe doit contenir au moins 8 caractères.');
}
if ($action === 'modifier' && $id === $compte['id'] && $role !== 'Administrateur') {
    retour('erreur', 'Vous ne pouvez pas retirer votre propre rôle.');
}

try {
    if ($action === 'ajouter') {
        $requete = $pdo->prepare(
            'INSERT INTO utilisateur (nom, email, role, mot_de_passe_hash) VALUES (?, ?, ?, ?)');
        $requete->execute([$nom, $email, $role, password_hash($motDePasse, PASSWORD_DEFAULT)]);
    } else {
        $pdo->prepare('UPDATE utilisateur SET nom = ?, email = ?, role = ? WHERE id = ?')
            ->execute([$nom, $email, $role, $id]);
        if ($motDePasse !== '') {
            $pdo->prepare('UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?')
                ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
        }
    }
} catch (PDOException $e) {
    if ($e->getCode() !== '23000') { // 23000 : contrainte violée, ici l'e-mail unique
        throw $e;
    }
    retour('erreur', 'Cet e-mail est déjà utilisé.');
}
retour('succes', $action === 'ajouter' ? 'Compte créé.' : 'Compte modifié.');