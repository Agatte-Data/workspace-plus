<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Gestionnaire');
verifierJeton();

function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? trim($_POST[$nom]) : '';
}
function retour(string $cle, string $message): void {
    $_SESSION[$cle] = $message;
    header('Location: ../public/indisponibilites.php');
    exit;
}
// Le champ « datetime-local » envoie par exemple 2026-12-20T08:00
function dateHeure(string $valeur): ?string {
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $valeur);
    return $d && $d->format('Y-m-d\TH:i') === $valeur ? $d->format('Y-m-d H:i:s') : null;
}

$salleId = filter_var(lire('salle'), FILTER_VALIDATE_INT);
$debut = dateHeure(lire('debut'));
$fin = dateHeure(lire('fin'));
$motif = lire('motif');

$requete = $pdo->prepare('SELECT 1 FROM salle WHERE id = ?');
$requete->execute([$salleId]);
if (!$requete->fetchColumn()) {
    retour('erreur', 'Salle inconnue.');
}
if (!$debut || !$fin) {
    retour('erreur', 'Date ou heure invalide.');
}
if (substr($debut, 0, 10) < date('Y-m-d')) {
    retour('erreur', 'La période ne peut pas commencer dans le passé.');
}
if ($fin <= $debut) {
    retour('erreur', 'La fin doit être après le début.');
}
if ($motif === '' || mb_strlen($motif) > 255) {
    retour('erreur', 'Indiquez un motif (255 caractères maximum).');
}

try {
    $requete = $pdo->prepare('INSERT INTO indisponibilite (salle_id, debut, fin, motif) VALUES (?, ?, ?, ?)');
    $requete->execute([$salleId, $debut, $fin, $motif]);
} catch (PDOException $e) {
    if ($e->getCode() !== '45000') {
        throw $e;
    }
    retour('erreur', $e->errorInfo[2] . '. Traitez-la d’abord.');
}
retour('succes', 'Indisponibilité enregistrée.');