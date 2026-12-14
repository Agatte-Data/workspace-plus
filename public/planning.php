<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Gestionnaire');

$date = $_GET['date'] ?? date('Y-m-d');
$controle = is_string($date) ? DateTime::createFromFormat('Y-m-d', $date) : false;
if (!$controle || $controle->format('Y-m-d') !== $date) {
    $date = date('Y-m-d');
}

// Réservations actives et indisponibilités du jour, pour toutes les salles
$requete = $pdo->prepare(
    "SELECT d.salle_id, TIME_FORMAT(d.heure_debut, '%H:%i') AS debut,
            TIME_FORMAT(d.heure_fin, '%H:%i') AS fin,
            CONCAT(d.statut, ' : ', u.nom) AS detail
     FROM demande_reservation d
     JOIN utilisateur u ON u.id = d.demandeur_id
     WHERE d.date_reservation = ? AND d.statut IN ('En attente', 'Confirmée')
     UNION ALL
     SELECT salle_id, IF(debut <= ?, '00:00', DATE_FORMAT(debut, '%H:%i')),
            IF(fin >= ? + INTERVAL 1 DAY, '24:00', DATE_FORMAT(fin, '%H:%i')),
            CONCAT('Indisponible : ', motif)
     FROM indisponibilite
     WHERE debut < ? + INTERVAL 1 DAY AND fin > ?
     ORDER BY debut");
$requete->execute([$date, $date, $date, $date, $date]);

$occupations = [];
foreach ($requete->fetchAll() as $ligne) {
    $occupations[$ligne['salle_id']][] = $ligne; // rangement par salle
}
$salles = $pdo->query('SELECT id, nom, active FROM salle ORDER BY nom')->fetchAll();

$titre = 'Planning';
$pageActive = 'planning.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Planning du <?= date('d/m/Y', strtotime($date)) ?></h1>
<form class="carte filtres" method="get">
  <label>Jour <input type="date" name="date" value="<?= $date ?>"></label>
  <button>Afficher</button>
</form>
<div class="grille">
  <?php foreach ($salles as $s): ?>
    <article class="carte">
      <strong><?= htmlspecialchars($s['nom']) ?><?= $s['active'] ? '' : ' (désactivée)' ?></strong>
      <?php if (empty($occupations[$s['id']])): ?>
        <span>Aucune occupation.</span>
      <?php else: ?>
        <?php foreach ($occupations[$s['id']] as $o): ?>
          <span><?= $o['debut'] ?> à <?= $o['fin'] ?>, <?= htmlspecialchars($o['detail']) ?></span>
        <?php endforeach; ?>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>