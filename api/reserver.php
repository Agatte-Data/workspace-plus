<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Demandeur');
verifierJeton();

// Garde la saisie et revient au formulaire avec un message
function refuser(string $message): void {
    $_SESSION['erreur'] = $message;
    $_SESSION['saisie'] = $_POST;
    header('Location: ../public/reservation.php');
    exit;
}
function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? trim($_POST[$nom]) : '';
}
function formatValide(string $valeur, string $format): bool {
    $d = DateTime::createFromFormat($format, $valeur);
    return $d && $d->format($format) === $valeur;
}

$salleId = filter_var(lire('salle'), FILTER_VALIDATE_INT);
$date = lire('date');
$debut = lire('debut');
$fin = lire('fin');
$effectif = filter_var(lire('effectif'), FILTER_VALIDATE_INT);
$motif = lire('motif');

if (!formatValide($date, 'Y-m-d') || !formatValide($debut, 'H:i') || !formatValide($fin, 'H:i')) {
    refuser('Date ou heure invalide.');
}
if ($date < date('Y-m-d')) {
    refuser('La date ne peut pas être passée.');
}
if ($fin <= $debut) {
    refuser('L’heure de fin doit être après l’heure de début.');
}
if ($motif === '' || mb_strlen($motif) > 255) {
    refuser('Indiquez un motif de 255 caractères maximum.');
}

$requete = $pdo->prepare('SELECT capacite FROM salle WHERE id = ? AND active = 1');
$requete->execute([$salleId]);
$capacite = $requete->fetchColumn();
if ($capacite === false) {
    refuser('Cette salle n’est pas disponible.');
}
if ($effectif === false || $effectif < 1 || $effectif > $capacite) {
    refuser("Le nombre de participants doit être entre 1 et $capacite.");
}

// Les conflits et indisponibilités sont vérifiés par le trigger, au moment même de l'ajout
try {
    $requete = $pdo->prepare(
        'INSERT INTO demande_reservation
         (date_reservation, heure_debut, heure_fin, motif, effectif, demandeur_id, salle_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)');
    $requete->execute([$date, $debut, $fin, $motif, $effectif, $compte['id'], $salleId]);
} catch (PDOException $e) {
    if ($e->getCode() !== '45000') {
        throw $e;
    }
    // errorInfo[2] contient le message du trigger, ex. « RG05 : conflit... »
    refuser(preg_replace('/^RG\d+ : /', '', $e->errorInfo[2]));
}

$_SESSION['succes'] = 'Demande envoyée. Elle est en attente de décision.';
header('Location: ../public/demandeur.php');