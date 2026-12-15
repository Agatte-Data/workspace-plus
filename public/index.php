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
  <script src="js/mot_de_passe.js" defer></script>
  <script src="js/accueil.js" defer></script>
</head>
<body class="connexion">
  <header>WorkSpace+</header>
  <main>
    <h1>Réservez une salle sans conflit</h1>
    <?php if (isset($_SESSION['succes'])): ?>
  <p class="succes"><?= htmlspecialchars($_SESSION['succes']) ?></p>
  <?php unset($_SESSION['succes']); ?>
<?php endif; ?>
    <form class="carte" method="post" action="../api/connexion.php">
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <label>E-mail <input type="email" name="email" required autofocus></label>
      <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
      <?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
      <button>Se connecter</button>
      <a href="inscription.php">Créer un compte</a>
      <a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a>
    </form>
<?php require __DIR__ . '/inclus/pied.php'; ?>