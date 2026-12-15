<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Administrateur');

$salles = $pdo->query('SELECT * FROM salle ORDER BY nom')->fetchAll();
$batiments = $pdo->query('SELECT id, nom FROM batiment ORDER BY nom')->fetchAll();
$equipements = $pdo->query('SELECT id, libelle FROM equipement ORDER BY libelle')->fetchAll();
$liens = []; // équipements de chaque salle
foreach ($pdo->query('SELECT salle_id, equipement_id FROM salle_equipement') as $l) {
    $liens[$l['salle_id']][] = $l['equipement_id'];
}
$vide = ['id' => '', 'nom' => '', 'type' => 'Cours', 'capacite' => '', 'localisation' => '',
         'batiment_id' => '', 'photo_url' => '', 'active' => 1];

$titre = 'Salles';
$pageActive = 'gestion_salles.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Gestion des salles</h1>
<?php foreach (['succes', 'erreur'] as $cle): ?>
  <?php if (isset($_SESSION[$cle])): ?>
    <p class="<?= $cle ?>"><?= htmlspecialchars($_SESSION[$cle]) ?></p>
    <?php unset($_SESSION[$cle]); ?>
  <?php endif; ?>
<?php endforeach; ?>

<div class="grille">
  <?php foreach (array_merge([$vide], $salles) as $s): ?>
    <article class="carte">
      <?php if ($s['id']): ?>
        <img class="photo" src="<?= htmlspecialchars($s['photo_url']) ?>" alt="">
        <strong><?= htmlspecialchars($s['nom']) ?> (<?= $s['active'] ? 'active' : 'désactivée' ?>)</strong>
      <?php endif; ?>
      <details>
        <summary><?= $s['id'] ? 'Modifier' : 'Ajouter une salle' ?></summary>
        <form class="carte" method="post" action="../api/salle.php" enctype="multipart/form-data">
          <input type="hidden" name="jeton" value="<?= jeton() ?>">
          <input type="hidden" name="action" value="enregistrer">
          <input type="hidden" name="id" value="<?= $s['id'] ?>">
          <label>Nom <input type="text" name="nom" maxlength="100" value="<?= htmlspecialchars($s['nom']) ?>" required></label>
          <label>Type
            <select name="type">
              <?php foreach (['Cours', 'Réunion', 'Travail'] as $t): ?>
                <option <?= $t === $s['type'] ? 'selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Capacité <input type="number" name="capacite" min="1" max="10000" value="<?= $s['capacite'] ?>" required></label>
          <label>Localisation <input type="text" name="localisation" maxlength="150" value="<?= htmlspecialchars($s['localisation']) ?>" required></label>
          <label>Bâtiment
            <select name="batiment">
              <?php foreach ($batiments as $b): ?>
                <option value="<?= $b['id'] ?>" <?= $b['id'] == $s['batiment_id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['nom']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <fieldset>
            <legend>Équipements</legend>
            <?php foreach ($equipements as $e): ?>
              <span><input type="checkbox" name="equipements[]" value="<?= $e['id'] ?>"
                <?= in_array($e['id'], $liens[$s['id']] ?? []) ? 'checked' : '' ?>>
                <?= htmlspecialchars($e['libelle']) ?></span>
            <?php endforeach; ?>
          </fieldset>
          <label>Photo <?= $s['id'] ? '(facultative)' : '' ?>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" <?= $s['id'] ? '' : 'required' ?>>
          </label>
          <button>Enregistrer</button>
        </form>
      </details>
      <?php if ($s['id']): ?>
        <form method="post" action="../api/salle.php">
          <input type="hidden" name="jeton" value="<?= jeton() ?>">
          <input type="hidden" name="action" value="basculer">
          <input type="hidden" name="id" value="<?= $s['id'] ?>">
          <button><?= $s['active'] ? 'Désactiver' : 'Activer' ?></button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>