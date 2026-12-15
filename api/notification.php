<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Demandeur', 'Gestionnaire');
verifierJeton();

$id = $_POST['id'] ?? '';
if ($id === 'toutes') {
    $pdo->prepare('UPDATE notification SET lue = 1 WHERE utilisateur_id = ?')
        ->execute([$compte['id']]);
} else {
    // utilisateur_id empêche de modifier la notification d'une autre personne
    $pdo->prepare('UPDATE notification SET lue = 1 WHERE id = ? AND utilisateur_id = ?')
        ->execute([filter_var($id, FILTER_VALIDATE_INT), $compte['id']]);
}
header('Location: ../public/notifications.php');