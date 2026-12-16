<?php
require __DIR__ . '/../api/securite.php';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié - WorkSpace+</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="connexion">
  <header>WorkSpace+</header>
  <main>
    <h1>Mot de passe oublié</h1>
    <form class="carte" method="post" action="../api/oubli.php">
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <label>Votre e-mail <input type="email" name="email" required autofocus></label>
      <button>Recevoir un lien</button>
      <a href="index.php">Retour à la connexion</a>
    </form>
  </main>
  <?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>