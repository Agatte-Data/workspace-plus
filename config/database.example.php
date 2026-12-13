<?php
$dsn = 'mysql:host=127.0.0.1;dbname=workspace_plus;charset=utf8mb4';
$utilisateur = 'root';
$motDePasse = '';

$pdo = new PDO($dsn, $utilisateur, $motDePasse, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);