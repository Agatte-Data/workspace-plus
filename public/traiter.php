<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Gestionnaire');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$requete = $pdo->prepare(
    "SELECT d.*, s.nom AS salle, s.capacite, u.nom AS demandeur, u.email
     FROM demande_reservation d
     JOIN salle s ON s.id = d.salle_id
     JOIN utilisateur u ON u.id = d.demandeur_id
     WHERE d.id = ?");
$requete->execute([$id]);
$d = $requete->fetch();
if (!$d) {
    http_response_code(404);
    exit('Demande introuvable.');
}

$titre = 'Examiner une demande';
$pageActive = 'gestionnaire.php';
require __DIR__ . '/inclus/entete.php';
?>
<p><a href="gestionnaire.php">← Retour aux demandes</a></p>
<h1>Demande n° <?= $d['id'] ?></h1>
<article class="carte">
  <span>Demandeur : <strong><?= htmlspecialchars($d['demandeur']) ?></strong> (<?= htmlspecialchars($d['email']) ?>)</span>
  <span>Salle : <strong><?= htmlspecialchars($d['salle']) ?></strong></span>
  <span>Date : <?= date('d/m/Y', strtotime($d['date_reservation'])) ?></span>
  <span>Horaire : de <?= substr($d['heure_debut'], 0, 5) ?> à <?= substr($d['heure_fin'], 0, 5) ?></span>
  <span>Participants : <?= $d['effectif'] ?> sur <?= $d['capacite'] ?> places</span>
  <span>Motif : <?= htmlspecialchars($d['motif']) ?></span>
  <span>Statut : <strong><?= $d['statut'] ?></strong></span>
  <?php if ($d['statut'] === 'Refusée'): ?>
    <span>Motif du refus : <?= htmlspecialchars($d['motif_refus']) ?></span>
  <?php endif; ?>
</article>
<?php if (isset($_SESSION['erreur'])): ?>
  <p class="erreur"><?= htmlspecialchars($_SESSION['erreur']) ?></p>
  <?php unset($_SESSION['erreur']); ?>
<?php endif; ?>

<?php if ($d['statut'] === 'En attente'): ?>
  <form class="carte" method="post" action="../api/traiter.php">
    <input type="hidden" name="jeton" value="<?= jeton() ?>">
    <input type="hidden" name="id" value="<?= $d['id'] ?>">
    <button name="decision" value="accepter">Accepter</button>
    <label>Motif du refus <input type="text" name="motif_refus" maxlength="255"></label>
    <button name="decision" value="refuser">Refuser</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/inclus/pied.php'; ?>