<?php
// Ajout et modification des bâtiments et des équipements
require __DIR__ . '/securite.php';
$compte = exigerRole('Administrateur');
verifierJeton();

function lire(string $nom): string {
    return is_string($_POST[$nom] ?? null) ? trim($_POST[$nom]) : '';
}
$type = lire('type') === 'batiment' ? 'batiment' : 'equipement';
$page = $type === 'batiment' ? 'batiments.php' : 'equipements.php';

function retour(string $cle, string $message): void {
    global $page;
    $_SESSION[$cle] = $message;
    header("Location: ../public/$page");
    exit;
}

$id = filter_var(lire('id'), FILTER_VALIDATE_INT); // vide = ajout
$nom = lire('nom');
$adresse = lire('adresse');

if ($nom === '' || mb_strlen($nom) > ($type === 'batiment' ? 100 : 80)) {
    retour('erreur', 'Nom vide ou trop long.');
}
if ($type === 'batiment' && ($adresse === '' || mb_strlen($adresse) > 200)) {
    retour('erreur', 'Indiquez une adresse de 200 caractères maximum.');
}

try {
    if ($type === 'batiment') {
        $sql = $id ? 'UPDATE batiment SET nom = ?, adresse = ? WHERE id = ?'
                   : 'INSERT INTO batiment (nom, adresse) VALUES (?, ?)';
        $valeurs = [$nom, $adresse];
    } else {
        $sql = $id ? 'UPDATE equipement SET libelle = ? WHERE id = ?'
                   : 'INSERT INTO equipement (libelle) VALUES (?)';
        $valeurs = [$nom];
    }
    if ($id) {
        $valeurs[] = $id;
    }
    $pdo->prepare($sql)->execute($valeurs);
} catch (PDOException $e) {
    if ($e->getCode() !== '23000') {
        throw $e;
    }
    retour('erreur', 'Ce nom existe déjà.');
}
retour('succes', $id ? 'Modification enregistrée.' : 'Ajout effectué.');