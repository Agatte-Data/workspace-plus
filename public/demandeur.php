<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

// Les 3 prochaines demandes actives de la personne connectée
$requete = $pdo->prepare(
    "SELECT d.date_reservation, d.heure_debut, d.heure_fin, d.statut, s.nom, s.photo_url
     FROM demande_reservation d
     JOIN salle s ON s.id = d.salle_id
     WHERE d.demandeur_id = ? AND d.date_reservation >= CURDATE()
       AND d.statut IN ('En attente', 'Confirmée')
     ORDER BY d.date_reservation, d.heure_debut
     LIMIT 3");
$requete->execute([$compte['id']]);
$demandes = $requete->fetchAll();

$requete = $pdo->prepare('SELECT COUNT(*) FROM notification WHERE utilisateur_id = ? AND lue = 0');
$requete->execute([$compte['id']]);
$nonLues = $requete->fetchColumn();

$titre = 'Accueil';
$pageActive = 'demandeur.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Bonjour <?= htmlspecialchars($compte['nom']) ?></h1>
<?php if (isset($_SESSION['succes'])): ?>
  <p class="succes"><?= htmlspecialchars($_SESSION['succes']) ?></p>
  <?php unset($_SESSION['succes']); ?>
<?php endif; ?>
<p><a class="bouton" href="salles.php">Rechercher une salle</a></p>
<p><a href="notifications.php">Notifications non lues : <?= $nonLues ?></a></p>

<h2>Mes prochaines demandes</h2>
<?php if (!$demandes): ?>
  <p class="carte">Aucune demande en cours.</p>
<?php endif; ?>
<div class="grille">
  <?php foreach ($demandes as $d): ?>
    <article class="carte">
      <img class="photo" src="<?= htmlspecialchars($d['photo_url']) ?>" alt="">
      <strong><?= htmlspecialchars($d['nom']) ?></strong>
      <span><?= date('d/m/Y', strtotime($d['date_reservation'])) ?>,
        de <?= substr($d['heure_debut'], 0, 5) ?> à <?= substr($d['heure_fin'], 0, 5) ?></span>
      <span><?= $d['statut'] ?></span>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>