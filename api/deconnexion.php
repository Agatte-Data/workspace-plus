<?php
require __DIR__ . '/securite.php';
verifierJeton();
$_SESSION = [];
session_destroy();
header('Location: ../public/index.php');