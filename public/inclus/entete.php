<?php
// Attend les variables $titre, $pageActive et $compte
$menus = [
    'Demandeur' => [
        'demandeur.php'     => 'Accueil',
        'salles.php'        => 'Salles',
        'mes_demandes.php'  => 'Mes demandes',
        'notifications.php' => 'Notifications',
    ],
    'Gestionnaire' => [
        'gestionnaire.php'     => 'Demandes',
        'planning.php'         => 'Planning',
        'indisponibilites.php' => 'Indisponibilités',
    ],
    'Administrateur' => [
        'administrateur.php' => 'Utilisateurs',
        'batiments.php'      => 'Bâtiments',
        'gestion_salles.php' => 'Salles',
        'equipements.php'    => 'Équipements',
        'reservations.php'   => 'Réservations',
    ],
];
$menu = $menus[$compte['role']] ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($titre) ?> - WorkSpace+</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="app">
  <header class="entete">
    <span>WorkSpace+</span>
    <form method="post" action="../api/deconnexion.php">
      <input type="hidden" name="jeton" value="<?= jeton() ?>">
      <button>Se déconnecter</button>
    </form>
  </header>
  <nav class="menu">
    <?php foreach ($menu as $fichier => $libelle): ?>
      <a href="<?= $fichier ?>" class="<?= $fichier === $pageActive ? 'actif' : '' ?>"><?= $libelle ?></a>
    <?php endforeach; ?>
  </nav>
  <main>