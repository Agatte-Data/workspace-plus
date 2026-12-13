<?php
require __DIR__ . '/../api/securite.php';
$compte = exigerRole('Demandeur');

// Lit une valeur de l'adresse ; renvoie '' si elle est absente ou anormale
function lire(string $nom): string {
    return is_string($_GET[$nom] ?? null) ? $_GET[$nom] : '';
}
function formatValide(string $valeur, string $format): bool {
    $d = DateTime::createFromFormat($format, $valeur);
    return $d && $d->format($format) === $valeur;
}

$date = lire('date');
$debut = lire('debut');
$fin = lire('fin');
$type = lire('type');
$types = ['Cours', 'Réunion', 'Travail'];

$conditions = ['s.active = 1'];
$valeurs = [];
$erreur = '';

if (in_array($type, $types, true)) {
    $conditions[] = 's.type = ?';
    $valeurs[] = $type;
}

// Recherche par créneau : les trois champs vont ensemble
if ($date . $debut . $fin !== '') {
    if (!formatValide($date, 'Y-m-d') || !formatValide($debut, 'H:i') || !formatValide($fin, 'H:i')) {
        $erreur = 'Renseignez la date, l’heure de début et l’heure de fin.';
    } elseif ($date < date('Y-m-d')) {
        $erreur = 'La date ne peut pas être passée.';
    } elseif ($fin <= $debut) {
        $erreur = 'L’heure de fin doit être après l’heure de début.';
    } else {
        $conditions[] = "NOT EXISTS (SELECT 1 FROM demande_reservation d
            WHERE d.salle_id = s.id AND d.date_reservation = ?
              AND d.statut IN ('En attente', 'Confirmée')
              AND d.heure_debut < ? AND d.heure_fin > ?)";
        array_push($valeurs, $date, $fin, $debut);
        $conditions[] = "NOT EXISTS (SELECT 1 FROM indisponibilite i
            WHERE i.salle_id = s.id AND i.debut < ? AND i.fin > ?)";
        array_push($valeurs, "$date $fin", "$date $debut");
    }
}

$salles = [];
if (!$erreur) {
    // Seuls des morceaux écrits par nous sont assemblés ; les saisies passent par les ?
    $requete = $pdo->prepare(
        "SELECT s.id, s.nom, s.type, s.capacite, s.photo_url, b.nom AS batiment,
                GROUP_CONCAT(e.libelle ORDER BY e.libelle SEPARATOR ', ') AS equipements
         FROM salle s
         JOIN batiment b ON b.id = s.batiment_id
         LEFT JOIN salle_equipement se ON se.salle_id = s.id
         LEFT JOIN equipement e ON e.id = se.equipement_id
         WHERE " . implode(' AND ', $conditions) . "
         GROUP BY s.id
         ORDER BY s.nom");
    $requete->execute($valeurs);
    $salles = $requete->fetchAll();
}

$titre = 'Salles';
$pageActive = 'salles.php';
require __DIR__ . '/inclus/entete.php';
?>
<h1>Nos salles</h1>
<form class="carte filtres" method="get">
  <label>Date <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($date) ?>"></label>
  <label>Début <input type="time" name="debut" value="<?= htmlspecialchars($debut) ?>"></label>
  <label>Fin <input type="time" name="fin" value="<?= htmlspecialchars($fin) ?>"></label>
  <label>Type
    <select name="type">
      <option value="">Tous</option>
      <?php foreach ($types as $t): ?>
        <option <?= $t === $type ? 'selected' : '' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button>Rechercher</button>
  <a href="salles.php">Réinitialiser</a>
</form>

<?php if ($erreur): ?>
  <p class="erreur"><?= $erreur ?></p>
<?php elseif (!$salles): ?>
  <p class="carte">Aucune salle ne correspond à votre recherche.</p>
<?php endif; ?>
<div class="grille">
  <?php foreach ($salles as $s): ?>
    <article class="carte">
      <img class="photo" src="<?= htmlspecialchars($s['photo_url']) ?>"
           alt="Photo : <?= htmlspecialchars($s['nom']) ?>">
      <strong><?= htmlspecialchars($s['nom']) ?></strong>
      <span><?= $s['type'] ?>, <?= $s['capacite'] ?> places</span>
      <span><?= htmlspecialchars($s['batiment']) ?></span>
      <span><?= htmlspecialchars($s['equipements'] ?? 'Sans équipement') ?></span>
      <a class="bouton" href="salle.php?id=<?= $s['id'] ?>&amp;date=<?= urlencode($date) ?>">Voir les détails</a>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inclus/pied.php'; ?>