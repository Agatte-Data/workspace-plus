<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Demandeur');
verifierJeton();

// Un id rempli signifie « modification »
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;

// Garde la saisie et revient au formulaire avec un message
function refuser(string $message): void {
    global $id;
    $_SESSION['erreur'] = $message;
    $_SESSION['saisie'] = $_POST;
    header('Location: ../public/reservation.php' . ($id ? "?id=$id" : ''));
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
if ($date === date('Y-m-d') && $debut < date('H:i')) {
    refuser('Cette heure est déjà passée.');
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

if ($id) {
    // On ne modifie que SA demande, tant qu'elle est en attente
    $requete = $pdo->prepare(
        "SELECT 1 FROM demande_reservation
         WHERE id = ? AND demandeur_id = ? AND statut = 'En attente'");
    $requete->execute([$id, $compte['id']]);
    if (!$requete->fetchColumn()) {
        $_SESSION['succes'] = 'Cette demande ne peut pas être modifiée.';
        header('Location: ../public/demandeur.php');
        exit;
    }
}

$valeurs = [$date, $debut, $fin, $motif, $effectif, $salleId];

// Les conflits et indisponibilités sont vérifiés par les triggers, au moment même de l'écriture
try {
    if ($id) {
        $requete = $pdo->prepare(
            'UPDATE demande_reservation
             SET date_reservation = ?, heure_debut = ?, heure_fin = ?, motif = ?, effectif = ?, salle_id = ?
             WHERE id = ? AND demandeur_id = ?');
        array_push($valeurs, $id, $compte['id']);
    } else {
        $requete = $pdo->prepare(
            'INSERT INTO demande_reservation
             (date_reservation, heure_debut, heure_fin, motif, effectif, salle_id, demandeur_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)');
        $valeurs[] = $compte['id'];
    }
    $requete->execute($valeurs);
} catch (PDOException $e) {
    if ($e->getCode() !== '45000') {
        throw $e;
    }
    // errorInfo[2] contient le message du trigger, ex. « RG05 : conflit... »
    refuser(preg_replace('/^RG\d+ : /', '', $e->errorInfo[2]));
}

$_SESSION['succes'] = $id
    ? 'Demande modifiée. Elle reste en attente de décision.'
    : 'Demande envoyée. Elle est en attente de décision.';
header('Location: ../public/demandeur.php');