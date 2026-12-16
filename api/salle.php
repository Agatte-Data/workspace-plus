<?php
require __DIR__ . '/securite.php';
$compte = exigerRole('Administrateur');
verifierJeton();

function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? trim($_POST[$nom]) : '';
}
function retour(string $cle, string $message): void {
    $_SESSION[$cle] = $message;
    header('Location: ../public/gestion_salles.php');
    exit;
}

$action = lire('action');
$id = filter_var(lire('id'), FILTER_VALIDATE_INT); // vide = nouvelle salle

if ($action === 'basculer') {
    $pdo->prepare('UPDATE salle SET active = NOT active WHERE id = ?')->execute([$id]);
    retour('succes', 'État de la salle modifié.');
}

$nom = lire('nom');
$type = lire('type');
$capacite = filter_var(lire('capacite'), FILTER_VALIDATE_INT);
$localisation = lire('localisation');
$batiment = filter_var(lire('batiment'), FILTER_VALIDATE_INT);
$equipements = array_filter((array) ($_POST['equipements'] ?? []), 'is_numeric');

if ($nom === '' || mb_strlen($nom) > 100 || $localisation === '' || mb_strlen($localisation) > 150) {
    retour('erreur', 'Nom ou localisation vide ou trop long.');
}
if (!in_array($type, ['Cours', 'Réunion', 'Travail'], true)) {
    retour('erreur', 'Type de salle invalide.');
}
if ($capacite === false || $capacite < 1 || $capacite > 10000) {
    retour('erreur', 'La capacité doit être un nombre entre 1 et 10000.');
}
$requete = $pdo->prepare('SELECT 1 FROM batiment WHERE id = ?');
$requete->execute([$batiment]);
if (!$requete->fetchColumn()) {
    retour('erreur', 'Bâtiment inconnu.');
}

// La photo : on contrôle son contenu réel, pas seulement son nom
$photo = null;
$fichier = $_FILES['photo'] ?? null;
if ($fichier && $fichier['error'] !== UPLOAD_ERR_NO_FILE) {
    $formats = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $infos = $fichier['error'] === UPLOAD_ERR_OK ? @getimagesize($fichier['tmp_name']) : false;
    if (!$infos || !isset($formats[$infos[2]]) || $fichier['size'] > 5 * 1024 * 1024) {
        retour('erreur', 'Choisissez une image JPEG, PNG ou WebP de 5 Mo maximum.');
    }
    // Nom choisi par nous : jamais celui envoyé par le navigateur
    $nomFichier = bin2hex(random_bytes(8)) . '.' . $formats[$infos[2]];
    if (!move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../public/images/salles/' . $nomFichier)) {
        retour('erreur', 'La photo n’a pas pu être enregistrée.');
    }
    $photo = 'images/salles/' . $nomFichier;
}
if (!$id && !$photo) {
    retour('erreur', 'Ajoutez une photo de la salle.');
}

try {
    // Transaction : la salle et ses équipements sont enregistrés ensemble, ou pas du tout
    $pdo->beginTransaction();
    $valeurs = [$nom, $type, $capacite, $localisation, $batiment];
    if ($id) {
        $pdo->prepare('UPDATE salle SET nom = ?, type = ?, capacite = ?, localisation = ?, batiment_id = ?
                       WHERE id = ?')->execute([...$valeurs, $id]);
        if ($photo) {
            $pdo->prepare('UPDATE salle SET photo_url = ? WHERE id = ?')->execute([$photo, $id]);
        }
    } else {
        $pdo->prepare('INSERT INTO salle (nom, type, capacite, localisation, batiment_id, photo_url)
                       VALUES (?, ?, ?, ?, ?, ?)')->execute([...$valeurs, $photo]);
        $id = (int) $pdo->lastInsertId();
    }
    $pdo->prepare('DELETE FROM salle_equipement WHERE salle_id = ?')->execute([$id]);
    $ajout = $pdo->prepare('INSERT INTO salle_equipement (salle_id, equipement_id) VALUES (?, ?)');
    foreach ($equipements as $equipement) {
        $ajout->execute([$id, $equipement]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($photo) {
        unlink(__DIR__ . '/../public/' . $photo);
    }
    if ($e->getCode() !== '23000') {
        throw $e;
    }
    retour('erreur', 'Ce nom existe déjà dans ce bâtiment.');
}
retour('succes', 'Salle enregistrée.');