<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Gestionnaire');

$salles = $pdo->query('SELECT id, nom FROM salle ORDER BY nom')->fetchAll();
// Uniquement les périodes en cours ou à venir
$periodes = $pdo->query(
    'SELECT i.*, s.nom AS salle FROM indisponibilite i
     JOIN salle s ON s.id = i.salle_id
     WHERE i.fin >= NOW() ORDER BY i.debut')->fetchAll();

$titre = 'Indisponibilités';
$pageActive = 'indisponibilites.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Déclarer une indisponibilité</h1>
<?php foreach (['succes', 'erreur'] as $cle): ?>
  <?php if (isset($_SESSION[$cle])): ?>
    <p class="<?= $cle ?>"><?= htmlspecialchars($_SESSION[$cle]) ?></p>
    <?php unset($_SESSION[$cle]); ?>
  <?php endif; ?>
<?php endforeach; ?>

<form class="carte" method="post" action="../api/indisponibilite.php">
  <input type="hidden" name="jeton" value="<?= jeton() ?>">
  <label>Salle
    <select name="salle" required>
      <?php foreach ($salles as $s): ?>
        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Début <input type="datetime-local" name="debut" required></label>
  <label>Fin <input type="datetime-local" name="fin" required></label>
  <label>Motif <input type="text" name="motif" maxlength="255" required></label>
  <button>Déclarer</button>
</form>

<h2>Périodes en cours et à venir</h2>
<?php if (!$periodes): ?>
  <p class="carte">Aucune indisponibilité.</p>
<?php endif; ?>
<div class="grille">
  <?php foreach ($periodes as $p): ?>
    <article class="carte">
      <strong><?= htmlspecialchars($p['salle']) ?></strong>
      <span>Du <?= date('d/m/Y à H:i', strtotime($p['debut'])) ?></span>
      <span>au <?= date('d/m/Y à H:i', strtotime($p['fin'])) ?></span>
      <span>Motif : <?= htmlspecialchars($p['motif']) ?></span>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>