<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Administrateur');
$equipements = $pdo->query('SELECT id, libelle FROM equipement ORDER BY libelle')->fetchAll();
$titre = 'Équipements';
$pageActive = 'equipements.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Équipements</h1>
<?php foreach (['succes', 'erreur'] as $cle): ?>
  <?php if (isset($_SESSION[$cle])): ?>
    <p class="<?= $cle ?>"><?= htmlspecialchars($_SESSION[$cle]) ?></p>
    <?php unset($_SESSION[$cle]); ?>
  <?php endif; ?>
<?php endforeach; ?>
<div class="grille">
  <?php foreach (array_merge($equipements, [['id' => '', 'libelle' => '']]) as $e): ?>
    <form class="carte" method="post" action="../api/referentiel.php">
      <strong><?= $e['id'] ? 'Modifier' : 'Nouvel équipement' ?></strong>
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <input type="hidden" name="type" value="equipement">
      <input type="hidden" name="id" value="<?= $e['id'] ?>">
      <label>Libellé <input type="text" name="nom" maxlength="80" value="<?= htmlspecialchars($e['libelle']) ?>" required></label>
      <button><?= $e['id'] ? 'Enregistrer' : 'Ajouter' ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>