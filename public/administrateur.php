<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Administrateur');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace administrateur - WorkSpace+</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>WorkSpace+</header>
  <main>
    <h1>Espace administratuer</h1>
    <div class="carte">
      <p>Bonjour <?= htmlspecialchars($compte['nom']) ?></p>
      <form method="post" action="../api/deconnexion.php">
        <input type="hidden" name="jeton" value="<?= jeton() ?>">
        <button>Se déconnecter</button>
      </form>
    </div>
  </main>
</body>
</html>