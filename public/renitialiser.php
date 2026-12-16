<?php
require __DIR__ . '/../api/securite.php';
$cle = is_string($_GET['cle'] ?? null) ? $_GET['cle'] : '';
$requete = $pdo->prepare(
    'SELECT 1 FROM reinitialisation WHERE cle_hash = ? AND utilisee = 0 AND expire_le > NOW()');
$requete->execute([hash('sha256', $cle)]);
$valide = (bool) $requete->fetchColumn();
$erreur = $_SESSION['erreur'] ?? '';
unset($_SESSION['erreur']);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <title>Nouveau mot de passe - WorkSpace+</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/mot_de_passe.js" defer></script>
</head>
<body class="connexion">
  <header>WorkSpace+</header>
  <main>
    <h1>Nouveau mot de passe</h1>
    <?php if (!$valide): ?>
      <p class="carte">Ce lien est invalide, expiré ou déjà utilisé.
        <a href="mot_de_passe_oublie.php">Demander un nouveau lien</a></p>
    <?php else: ?>
      <?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
      <form class="carte" method="post" action="../api/reinitialiser.php">
        <input type="hidden" name="jeton" value="<?= jeton() ?>">
        <input type="hidden" name="cle" value="<?= htmlspecialchars($cle) ?>">
        <label>Nouveau mot de passe (8 caractères minimum) <input type="password" name="mot_de_passe" minlength="8" autocomplete="new-password" required></label>
        <label>Confirmer <input type="password" name="confirmation" minlength="8" autocomplete="new-password" required></label>
        <button>Changer le mot de passe</button>
      </form>
    <?php endif; ?>
  </main>
  <?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>