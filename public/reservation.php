<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

$salles = $pdo->query('SELECT id, nom, capacite FROM salle WHERE active = 1 ORDER BY nom')->fetchAll();

// reservation.php?id=4 : on modifie la demande n° 4 ; sans id, on en crée une
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$demande = [];
if ($id) {
    $requete = $pdo->prepare(
        "SELECT salle_id AS salle, date_reservation AS date,
                TIME_FORMAT(heure_debut, '%H:%i') AS debut,
                TIME_FORMAT(heure_fin, '%H:%i') AS fin, effectif, motif
         FROM demande_reservation
         WHERE id = ? AND demandeur_id = ? AND statut = 'En attente'");
    $requete->execute([$id, $compte['id']]);
    $demande = $requete->fetch();
    if (!$demande) {
        http_response_code(404);
        exit('Demande introuvable ou non modifiable.');
    }
    $demande['salle'] = (string) $demande['salle'];
}

// Priorité : la saisie après une erreur, puis la demande à modifier, puis l'adresse
$saisie = $_SESSION['saisie'] ?? ($demande ?: $_GET);
$erreur = $_SESSION['erreur'] ?? '';
unset($_SESSION['saisie'], $_SESSION['erreur']);

function ancien(string $nom): string {
    global $saisie;
    $valeur = $saisie[$nom] ?? '';
    return htmlspecialchars((string) (is_array($valeur) ? '' : $valeur));
}

$titre = $id ? 'Modifier' : 'Réserver';
$pageActive = $id ? 'mes_demandes.php' : 'salles.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1><?= $id ? 'Modifier la demande n° ' . $id : 'Nouvelle demande' ?></h1>
<?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
<form class="carte" method="post" action="../api/reserver.php">
  <input type="hidden" name="jeton" value="<?= jeton() ?>">
  <input type="hidden" name="id" value="<?= $id ?: '' ?>">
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
  <button><?= $id ? 'Enregistrer les modifications' : 'Envoyer la demande' ?></button>
</form>
<?php require __DIR__ . '/inclus/pied.php'; ?>