<?php
require __DIR__ . '/../api/securite.php';
$erreur = $_SESSION['erreur'] ?? '';
unset($_SESSION['erreur']); // le message ne s'affiche qu'une fois
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion - WorkSpace+</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/accueil.js" defer></script>
</head>
<body>
  <header>WorkSpace+</header>
  <main>
    <h1>Réservez une salle sans conflit</h1>
    <form class="carte" method="post" action="../api/connexion.php">
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <label>E-mail <input type="email" name="email" required autofocus></label>
      <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
      <?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
      <button>Se connecter</button>
    </form>
  </main>
</body>
</html>