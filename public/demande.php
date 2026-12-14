<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// La demande doit exister ET appartenir à la personne connectée
$requete = $pdo->prepare(
    "SELECT d.*, s.nom AS salle, b.nom AS batiment, g.nom AS gestionnaire
     FROM demande_reservation d
     JOIN salle s ON s.id = d.salle_id
     JOIN batiment b ON b.id = s.batiment_id
     LEFT JOIN utilisateur g ON g.id = d.gestionnaire_id
     WHERE d.id = ? AND d.demandeur_id = ?");
$requete->execute([$id, $compte['id']]);
$d = $requete->fetch();
if (!$d) {
    http_response_code(404);
    exit('Demande introuvable.');
}

$titre = 'Détail de la demande';
$pageActive = 'mes_demandes.php';
require __DIR__ . '/inclus/entete.php';
?>
<p><a href="mes_demandes.php">← Retour à mes demandes</a></p>
<h1>Demande n° <?= $d['id'] ?></h1>
<article class="carte">
  <span>Salle : <strong><?= htmlspecialchars($d['salle']) ?></strong> (<?= htmlspecialchars($d['batiment']) ?>)</span>
  <span>Date : <?= date('d/m/Y', strtotime($d['date_reservation'])) ?></span>
  <span>Horaire : de <?= substr($d['heure_debut'], 0, 5) ?> à <?= substr($d['heure_fin'], 0, 5) ?></span>
  <span>Participants : <?= $d['effectif'] ?></span>
  <span>Motif : <?= htmlspecialchars($d['motif']) ?></span>
  <span>Statut : <strong><?= $d['statut'] ?></strong></span>
  <span>Envoyée le <?= date('d/m/Y à H:i', strtotime($d['date_creation'])) ?></span>
  <?php if ($d['gestionnaire']): ?>
    <span>Traitée par : <?= htmlspecialchars($d['gestionnaire']) ?></span>
  <?php endif; ?>
  <?php if ($d['statut'] === 'Refusée'): ?>
    <span>Motif du refus : <?= htmlspecialchars($d['motif_refus']) ?></span>
  <?php endif; ?>
</article>
<?php if ($d['statut'] === 'En attente'): ?>
  <p><a class="bouton" href="reservation.php?id=<?= $d['id'] ?>">Modifier la demande</a></p>
  <form method="post" action="../api/annuler.php"
        onsubmit="return confirm('Annuler cette demande ?')">
    <input type="hidden" name="jeton" value="<?= jeton() ?>">
    <input type="hidden" name="id" value="<?= $d['id'] ?>">
    <button>Annuler la demande</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/inclus/pied.php'; ?>