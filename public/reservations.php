<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Administrateur');

$statuts = ['En attente', 'Confirmée', 'Refusée', 'Annulée'];
$statut = $_GET['statut'] ?? '';
$statut = in_array($statut, $statuts, true) ? $statut : '';

// Consultation seulement : l'administrateur ne décide pas à la place du gestionnaire
$requete = $pdo->prepare(
    "SELECT d.*, s.nom AS salle, u.nom AS demandeur
     FROM demande_reservation d
     JOIN salle s ON s.id = d.salle_id
     JOIN utilisateur u ON u.id = d.demandeur_id
     WHERE ? = '' OR d.statut = ?
     ORDER BY d.date_reservation DESC, d.heure_debut DESC");
$requete->execute([$statut, $statut]);
$demandes = $requete->fetchAll();

$titre = 'Réservations';
$pageActive = 'reservations.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Toutes les réservations</h1>
<form class="carte filtres" method="get">
  <label>Statut
    <select name="statut">
      <option value="">Tous</option>
      <?php foreach ($statuts as $s): ?>
        <option <?= $s === $statut ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button>Filtrer</button>
</form>
<?php if (!$demandes): ?>
  <p class="carte">Aucune réservation.</p>
<?php endif; ?>
<div class="grille">
  <?php foreach ($demandes as $d): ?>
    <article class="carte">
      <strong><?= htmlspecialchars($d['salle']) ?></strong>
      <span><?= htmlspecialchars($d['demandeur']) ?></span>
      <span><?= date('d/m/Y', strtotime($d['date_reservation'])) ?>,
        de <?= substr($d['heure_debut'], 0, 5) ?> à <?= substr($d['heure_fin'], 0, 5) ?></span>
      <span>Statut : <?= $d['statut'] ?></span>
      <span>Motif : <?= htmlspecialchars($d['motif']) ?></span>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>