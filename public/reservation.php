<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

$salles = $pdo->query('SELECT id, nom, capacite FROM salle WHERE active = 1 ORDER BY nom')->fetchAll();

// Après une erreur, on reprend la saisie ; sinon, les valeurs de l'adresse
$saisie = $_SESSION['saisie'] ?? $_GET;
$erreur = $_SESSION['erreur'] ?? '';
unset($_SESSION['saisie'], $_SESSION['erreur']);

function ancien(string $nom): string {
    global $saisie;
    $valeur = $saisie[$nom] ?? '';
    return is_string($valeur) ? htmlspecialchars($valeur) : '';
}

$titre = 'Réserver';
$pageActive = 'salles.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Nouvelle demande</h1>
<?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
<form class="carte" method="post" action="../api/reserver.php">
  <input type="hidden" name="jeton" value="<?= jeton() ?>">
  <label>Salle
    <select name="salle" required>
      <?php foreach ($salles as $s): ?>
        <option value="<?= $s['id'] ?>" <?= (string) $s['id'] === ancien('salle') ? 'selected' : '' ?>>
          <?= htmlspecialchars($s['nom']) ?> (<?= $s['capacite'] ?> places)
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Date <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= ancien('date') ?>" required></label>
  <label>Heure de début <input type="time" name="debut" value="<?= ancien('debut') ?>" required></label>
  <label>Heure de fin <input type="time" name="fin" value="<?= ancien('fin') ?>" required></label>
  <label>Nombre de participants <input type="number" name="effectif" min="1" value="<?= ancien('effectif') ?>" required></label>
  <label>Motif <input type="text" name="motif" maxlength="255" value="<?= ancien('motif') ?>" required></label>
  <button>Envoyer la demande</button>
</form>
<?php require __DIR__ . '/inclus/pied.php'; ?>