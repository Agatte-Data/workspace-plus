<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Gestionnaire');
verifierJeton();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$decision = $_POST['decision'] ?? '';
$motif = is_string($_POST['motif_refus'] ?? null) ? trim($_POST['motif_refus']) : '';

// Garde un message et revient à la demande
function retour(int $id, string $message): void {
    $_SESSION['erreur'] = $message;
    header("Location: ../public/traiter.php?id=$id");
    exit;
}
if (!$id || !in_array($decision, ['accepter', 'refuser'], true)) {
    http_response_code(400);
    exit('Requête invalide.');
}
if ($decision === 'refuser' && ($motif === '' || mb_strlen($motif) > 255)) {
    retour($id, 'Indiquez un motif de refus (255 caractères maximum).'); // RG08
}

$statut = $decision === 'accepter' ? 'Confirmée' : 'Refusée';
$motifRefus = $decision === 'refuser' ? $motif : null;

try {
    // RG07 : seule une demande en attente peut être traitée
    $requete = $pdo->prepare(
        "UPDATE demande_reservation
         SET statut = ?, motif_refus = ?, gestionnaire_id = ?
         WHERE id = ? AND statut = 'En attente'");
    $requete->execute([$statut, $motifRefus, $compte['id'], $id]);
} catch (PDOException $e) {
    if ($e->getCode() !== '45000') {
        throw $e;
    }
    retour($id, preg_replace('/^RG\d+ : /', '', $e->errorInfo[2]));
}

$_SESSION['succes'] = $requete->rowCount() === 1
    ? "Demande n° $id : $statut."
    : 'Cette demande a déjà été traitée ou annulée.';
header('Location: ../public/gestionnaire.php');