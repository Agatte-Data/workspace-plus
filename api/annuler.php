<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Demandeur');
verifierJeton();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

// Seulement MA demande, et seulement si elle est encore en attente
$requete = $pdo->prepare(
    "UPDATE demande_reservation SET statut = 'Annulée'
     WHERE id = ? AND demandeur_id = ? AND statut = 'En attente'");
$requete->execute([$id, $compte['id']]);

$_SESSION['succes'] = $requete->rowCount() === 1
    ? 'Demande annulée.'
    : 'Cette demande ne peut pas être annulée.';
header('Location: ../public/demandeur.php');