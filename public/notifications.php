<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur', 'Gestionnaire');

// Chacun ne voit que ses propres notifications
$requete = $pdo->prepare(
    'SELECT * FROM notification WHERE utilisateur_id = ? ORDER BY date_creation DESC, id DESC');
$requete->execute([$compte['id']]);
$notifications = $requete->fetchAll();

// La page de détail dépend du rôle
$detail = $compte['role'] === 'Gestionnaire' ? 'traiter.php' : 'demande.php';

$titre = 'Notifications';
$pageActive = 'notifications.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Notifications</h1>
<?php if (!$notifications): ?>
  <p class="carte">Aucune notification.</p>
<?php else: ?>
  <form method="post" action="../api/notification.php">
    <input type="hidden" name="jeton" value="<?= jeton() ?>">
    <button name="id" value="toutes">Tout marquer comme lu</button>
  </form>
<?php endif; ?>
<div class="grille">
  <?php foreach ($notifications as $n): ?>
    <article class="carte <?= $n['lue'] ? '' : 'non-lue' ?>">
      <strong><?= htmlspecialchars($n['message']) ?></strong>
      <span><?= date('d/m/Y à H:i', strtotime($n['date_creation'])) ?></span>
      <?php if ($n['demande_id']): ?>
        <a href="<?= $detail ?>?id=<?= $n['demande_id'] ?>">Voir la demande</a>
      <?php endif; ?>
      <?php if (!$n['lue']): ?>
        <form method="post" action="../api/notification.php">
          <input type="hidden" name="jeton" value="<?= jeton() ?>">
          <button name="id" value="<?= $n['id'] ?>">Marquer comme lue</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>