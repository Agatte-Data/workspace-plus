<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

// Uniquement les demandes de la personne connectée (RG09)
$requete = $pdo->prepare(
    "SELECT d.*, s.nom AS salle
     FROM demande_reservation d
     JOIN salle s ON s.id = d.salle_id
     WHERE d.demandeur_id = ?
     ORDER BY d.date_reservation DESC, d.heure_debut DESC");
$requete->execute([$compte['id']]);
$demandes = $requete->fetchAll();

$classes = [
    'En attente' => 'statut-attente',
    'Confirmée'  => 'statut-confirmee',
    'Refusée'    => 'statut-refusee',
    'Annulée'    => 'statut-annulee',
];

$titre = 'Mes demandes';
$pageActive = 'mes_demandes.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Mes demandes</h1>
<?php if (!$demandes): ?>
  <p class="carte">Vous n’avez pas encore de demande.</p>
<?php endif; ?>
<div class="grille">
  <?php foreach ($demandes as $d): ?>
    <article class="carte">
      <strong><?= htmlspecialchars($d['salle']) ?></strong>
      <span class="<?= $classes[$d['statut']] ?>"><?= $d['statut'] ?></span>
      <span><?= date('d/m/Y', strtotime($d['date_reservation'])) ?>,
        de <?= substr($d['heure_debut'], 0, 5) ?> à <?= substr($d['heure_fin'], 0, 5) ?></span>
      <span><?= $d['effectif'] ?> participant(s)</span>
      <span>Motif : <?= htmlspecialchars($d['motif']) ?></span>
      <?php if ($d['statut'] === 'Refusée'): ?>
        <span>Motif du refus : <?= htmlspecialchars($d['motif_refus']) ?></span>
      <?php endif; ?>
      <a class="bouton" href="demande.php?id=<?= $d['id'] ?>">Voir le détail</a>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>