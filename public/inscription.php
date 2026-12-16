<?php
require __DIR__ . '/../api/securite.php';
$erreur = $_SESSION['erreur'] ?? '';
$saisie = $_SESSION['saisie'] ?? [];
unset($_SESSION['erreur'], $_SESSION['saisie']);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Créer un compte - WorkSpace+</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/mot_de_passe.js" defer></script>
</head>
<body class="connexion">
  <header>WorkSpace+</header>
  <main>
    <h1>Créer un compte</h1>
    <form class="carte" method="post" action="../api/inscription.php">
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <label>Nom complet <input type="text" name="nom" maxlength="100" value="<?= htmlspecialchars($saisie['nom'] ?? '') ?>" required></label>
      <label>E-mail <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($saisie['email'] ?? '') ?>" required></label>
      <label>Mot de passe (8 caractères minimum) <input type="password" name="mot_de_passe" minlength="8" autocomplete="new-password" required></label>
      <label>Confirmer le mot de passe <input type="password" name="confirmation" minlength="8" autocomplete="new-password" required></label>
      <?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
      <button>Créer mon compte</button>
      <a href="index.php">J’ai déjà un compte</a>
    </form>
  </main>
  <?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>