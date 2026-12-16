<?php
date_default_timezone_set('Africa/Douala');
// Chargé par toutes les pages : ouvre la session et contrôle les accès
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require __DIR__ . '/../config/database.php';

// Jeton secret : prouve qu'un formulaire vient bien de notre site
function jeton(): string {
    return $_SESSION['jeton'] ??= bin2hex(random_bytes(32));
}

function verifierJeton(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(jeton(), $_POST['jeton'] ?? '')) {
        http_response_code(403);
        exit('Requête refusée.');
    }
}

function exigerRole(string ...$roles): array {
    global $pdo;
    header('Cache-Control: no-store');
    // Le rôle est relu dans la base : une désactivation agit immédiatement
    $requete = $pdo->prepare('SELECT id, nom, role FROM utilisateur WHERE id = ? AND actif = 1');
    $requete->execute([$_SESSION['id'] ?? 0]);
    $compte = $requete->fetch();
    if (!$compte) {
        header('Location: ../public/index.php');
        exit;
    }
    if (!in_array($compte['role'], $roles, true)) {
        http_response_code(403);
        exit('Accès interdit.');
    }
    return $compte;
}