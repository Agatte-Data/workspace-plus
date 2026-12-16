<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Administrateur');

$utilisateurs = $pdo->query('SELECT id, nom, email, role, actif FROM utilisateur ORDER BY nom')->fetchAll();
$roles = ['Demandeur', 'Gestionnaire', 'Administrateur'];

$titre = 'Utilisateurs';
$pageActive = 'administrateur.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Utilisateurs et rôles</h1>
<?php foreach (['succes', 'erreur'] as $cle): ?>
  <?php if (isset($_SESSION[$cle])): ?>
    <p class="<?= $cle ?>"><?= htmlspecialchars($_SESSION[$cle]) ?></p>
    <?php unset($_SESSION[$cle]); ?>
  <?php endif; ?>
<?php endforeach; ?>

<h2>Créer un compte</h2>
<form class="carte" method="post" action="../api/utilisateur.php">
  <input type="hidden" name="jeton" value="<?= jeton() ?>">
  <input type="hidden" name="action" value="ajouter">
  <label>Nom <input type="text" name="nom" maxlength="100" required></label>
  <label>E-mail <input type="email" name="email" maxlength="150" required></label>
  <label>Mot de passe <input type="password" name="mot_de_passe" minlength="8" autocomplete="new-password" required></label>
  <label>Rôle
    <select name="role">
      <?php foreach ($roles as $r): ?><option><?= $r ?></option><?php endforeach; ?>
    </select>
  </label>
  <button>Créer</button>
</form>

<h2>Comptes existants</h2>
<div class="grille">
  <?php foreach ($utilisateurs as $u): ?>
    <article class="carte">
      <strong><?= htmlspecialchars($u['nom']) ?></strong>
      <span><?= htmlspecialchars($u['email']) ?></span>
      <span><?= $u['role'] ?>, <?= $u['actif'] ? 'actif' : 'désactivé' ?></span>
      <details>
        <summary>Modifier</summary>
        <form class="carte" method="post" action="../api/utilisateur.php">
          <input type="hidden" name="jeton" value="<?= jeton() ?>">
          <input type="hidden" name="action" value="modifier">
          <input type="hidden" name="id" value="<?= $u['id'] ?>">
          <label>Nom <input type="text" name="nom" maxlength="100" value="<?= htmlspecialchars($u['nom']) ?>" required></label>
          <label>E-mail <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($u['email']) ?>" required></label>
          <label>Nouveau mot de passe (facultatif) <input type="password" name="mot_de_passe" minlength="8" autocomplete="new-password"></label>
          <label>Rôle
            <select name="role">
              <?php foreach ($roles as $r): ?>
                <option <?= $r === $u['role'] ? 'selected' : '' ?>><?= $r ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <button>Enregistrer</button>
        </form>
      </details>
      <?php if ($u['id'] !== $compte['id']): ?>
        <form method="post" action="../api/utilisateur.php">
          <input type="hidden" name="jeton" value="<?= jeton() ?>">
          <input type="hidden" name="action" value="basculer">
          <input type="hidden" name="id" value="<?= $u['id'] ?>">
          <button><?= $u['actif'] ? 'Désactiver' : 'Activer' ?></button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>