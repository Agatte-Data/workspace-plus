<?php
require __DIR__ . '/securite.php';
require __DIR__ . '/envoyer_email.php';
verifierJeton();

// Adresse fixée par nous : ne jamais la déduire de la requête du visiteur
const ADRESSE_SITE = 'http://localhost/workspace-plus/public/';

$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$requete = $pdo->prepare('SELECT id, nom, email FROM utilisateur WHERE email = ? AND actif = 1');
$requete->execute([$email]);
$compte = $requete->fetch();

if ($compte) {
    // Pas de nouvel envoi si un lien a été demandé il y a moins de 2 minutes
    $recent = $pdo->prepare('SELECT 1 FROM reinitialisation
        WHERE utilisateur_id = ? AND utilisee = 0 AND expire_le > NOW() + INTERVAL 28 MINUTE');
    $recent->execute([$compte['id']]);
    if (!$recent->fetchColumn()) {
        // Un nouveau lien annule les anciens
        $pdo->prepare('UPDATE reinitialisation SET utilisee = 1 WHERE utilisateur_id = ?')
            ->execute([$compte['id']]);
        $cle = bin2hex(random_bytes(32));
        // On enregistre l'empreinte de la clé, pas la clé elle-même
        $pdo->prepare('INSERT INTO reinitialisation (utilisateur_id, cle_hash, expire_le)
                       VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)')
            ->execute([$compte['id'], hash('sha256', $cle)]);
        envoyerEmail($compte['email'], 'Réinitialisation de votre mot de passe',
            "Bonjour {$compte['nom']},\nCe lien est valable 30 minutes :\n"
            . ADRESSE_SITE . "reinitialiser.php?cle=$cle");
    }
}

// Même réponse que le compte existe ou non
$_SESSION['succes'] = 'Si un compte existe pour cet e-mail, un lien a été envoyé.';
header('Location: ../public/index.php');