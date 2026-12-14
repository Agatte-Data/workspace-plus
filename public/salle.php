<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

// La salle demandée dans l'adresse : salle.php?id=2
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$requete = $pdo->prepare(
    "SELECT s.*, b.nom AS batiment, b.adresse
     FROM salle s JOIN batiment b ON b.id = s.batiment_id
     WHERE s.id = ? AND s.active = 1");
$requete->execute([$id]);
$salle = $requete->fetch();
if (!$salle) {
    http_response_code(404);
    exit('Salle introuvable.');
}

$requete = $pdo->prepare(
    "SELECT e.libelle FROM equipement e
     JOIN salle_equipement se ON se.equipement_id = e.id
     WHERE se.salle_id = ? ORDER BY e.libelle");
$requete->execute([$id]);
$equipements = $requete->fetchAll(PDO::FETCH_COLUMN);

// Jour consulté : celui choisi, sinon aujourd'hui
$date = $_GET['date'] ?? date('Y-m-d');
$controle = is_string($date) ? DateTime::createFromFormat('Y-m-d', $date) : false;
if (!$controle || $controle->format('Y-m-d') !== $date) {
    $date = date('Y-m-d');
}

// Créneaux occupés : réservations actives + indisponibilités
$requete = $pdo->prepare(
    "SELECT TIME_FORMAT(heure_debut, '%H:%i') AS debut,
            TIME_FORMAT(heure_fin, '%H:%i') AS fin, statut AS etat
     FROM demande_reservation
     WHERE salle_id = ? AND date_reservation = ? AND statut IN ('En attente', 'Confirmée')
     UNION ALL
     SELECT IF(debut <= ?, '00:00', DATE_FORMAT(debut, '%H:%i')),
            IF(fin >= ? + INTERVAL 1 DAY, '24:00', DATE_FORMAT(fin, '%H:%i')), 'Indisponible'
     FROM indisponibilite
     WHERE salle_id = ? AND debut < ? + INTERVAL 1 DAY AND fin > ?
     ORDER BY debut");
$requete->execute([$id, $date, $date, $date, $id, $date, $date]);
$creneaux = $requete->fetchAll();

$titre = $salle['nom'];
$pageActive = 'salles.php';
require __DIR__ . '/inclus/entete.php';
?>
<p><a href="salles.php">← Retour aux salles</a></p>
<h1><?= htmlspecialchars($salle['nom']) ?></h1>
<article class="carte">
  <img class="photo grande" src="<?= htmlspecialchars($salle['photo_url']) ?>"
       alt="Photo : <?= htmlspecialchars($salle['nom']) ?>">
  <span><?= $salle['type'] ?>, <?= $salle['capacite'] ?> places</span>
  <span><?= htmlspecialchars($salle['batiment'] . ', ' . $salle['localisation']) ?></span>
  <span><?= htmlspecialchars($salle['adresse']) ?></span>
  <span>Équipements : <?= htmlspecialchars(implode(', ', $equipements) ?: 'aucun') ?></span>
</article>

<h2>Disponibilités</h2>
<form class="carte" method="get">
  <input type="hidden" name="id" value="<?= $id ?>">
  <label>Date <input type="date" name="date" value="<?= $date ?>" min="<?= date('Y-m-d') ?>"></label>
  <button>Consulter</button>
</form>
<?php if (!$creneaux): ?>
  <p class="carte">Aucune occupation enregistrée ce jour-là.</p>
<?php else: ?>
  <ul class="carte">
    <?php foreach ($creneaux as $c): ?>
      <li>Occupée de <?= $c['debut'] ?> à <?= $c['fin'] ?> (<?= $c['etat'] ?>)</li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<p><a class="bouton" href="reservation.php?salle=<?= $id ?>&amp;date=<?= $date ?>">Réserver cette salle</a></p>
<?php require __DIR__ . '/inclus/pied.php'; ?>