<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Administrateur');
$batiments = $pdo->query('SELECT id, nom, adresse FROM batiment ORDER BY nom')->fetchAll();
$titre = 'Bâtiments';
$pageActive = 'batiments.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Bâtiments</h1>
<?php foreach (['succes', 'erreur'] as $cle): ?>
  <?php if (isset($_SESSION[$cle])): ?>
    <p class="<?= $cle ?>"><?= htmlspecialchars($_SESSION[$cle]) ?></p>
    <?php unset($_SESSION[$cle]); ?>
  <?php endif; ?>
<?php endforeach; ?>
<div class="grille">
  <?php foreach (array_merge($batiments, [['id' => '', 'nom' => '', 'adresse' => '']]) as $b): ?>
    <form class="carte" method="post" action="../api/referentiel.php">
      <strong><?= $b['id'] ? 'Modifier' : 'Nouveau bâtiment' ?></strong>
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <input type="hidden" name="type" value="batiment">
      <input type="hidden" name="id" value="<?= $b['id'] ?>">
      <label>Nom <input type="text" name="nom" maxlength="100" value="<?= htmlspecialchars($b['nom']) ?>" required></label>
      <label>Adresse <input type="text" name="adresse" maxlength="200" value="<?= htmlspecialchars($b['adresse']) ?>" required></label>
      <button><?= $b['id'] ? 'Enregistrer' : 'Ajouter' ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>