<?php
require __DIR__ . '/../config/database.php';
echo $pdo->query('SELECT COUNT(*) FROM salle')->fetchColumn();