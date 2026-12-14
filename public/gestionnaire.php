<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Gestionnaire');

function lire(string $nom, string $defaut = ''): string {
    return is_string($_GET[$nom] ?? null) ? $_GET[$nom] : $defaut;
}
$statuts = ['En attente', 'Confirmée', 'Refusée', 'Annulée', 'Toutes'];
$statut = lire('statut', 'En attente');
if (!in_array($statut, $statuts, true)) {
    $statut = 'En attente';
}
$salleId = filter_var(lire('salle'), FILTER_VALIDATE_INT);
$date = lire('date');

$conditions = ['1 = 1']; // toujours vrai : permet d'ajouter les filtres avec AND
$valeurs = [];
if ($statut !== 'Toutes') {
    $conditions[] = 'd.statut = ?';
    $valeurs[] = $statut;
}
if ($salleId) {
    $conditions[] = 'd.salle_id = ?';
    $valeurs[] = $salleId;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $conditions[] = 'd.date_reservation = ?';
    $valeurs[] = $date;
}

$requete = $pdo->prepare(
    "SELECT d.*, s.nom AS salle, u.nom AS demandeur
     FROM demande_reservation d
     JOIN salle s ON s.id = d.salle_id
     JOIN utilisateur u ON u.id = d.demandeur_id
     WHERE " . implode(' AND ', $conditions) . "
     ORDER BY d.date_reservation, d.heure_debut");
$requete->execute($valeurs);
$demandes = $requete->fetchAll();
$salles = $pdo->query('SELECT id, nom FROM salle ORDER BY nom')->fetchAll();

$titre = 'Demandes';
$pageActive = 'gestionnaire.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Demandes reçues</h1>
<?php if (isset($_SESSION['succes'])): ?>
  <p class="succes"><?= htmlspecialchars($_SESSION['succes']) ?></p>
  <?php unset($_SESSION['succes']); ?>
<?php endif; ?>
<form class="carte filtres" method="get">
  <label>Statut
    <select name="statut">
      <?php foreach ($statuts as $s): ?>
        <option <?= $s === $statut ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Salle
    <select name="salle">
      <option value="">Toutes</option>
      <?php foreach ($salles as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $s['id'] == $salleId ? 'selected' : '' ?>><?= htmlspecialchars($s['nom']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Date <input type="date" name="date" value="<?= htmlspecialchars($date) ?>"></label>
  <button>Filtrer</button>
  <a href="gestionnaire.php">Réinitialiser</a>
</form>

<?php if (!$demandes): ?>
  <p class="carte">Aucune demande ne correspond.</p>
<?php endif; ?>
<div class="grille">
  <?php foreach ($demandes as $d): ?>
    <article class="carte">
      <strong><?= htmlspecialchars($d['salle']) ?></strong>
      <span><?= htmlspecialchars($d['demandeur']) ?></span>
      <span><?= date('d/m/Y', strtotime($d['date_reservation'])) ?>,
        de <?= substr($d['heure_debut'], 0, 5) ?> à <?= substr($d['heure_fin'], 0, 5) ?></span>
      <span>Statut : <?= $d['statut'] ?></span>
      <a class="bouton" href="traiter.php?id=<?= $d['id'] ?>">Examiner</a>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>