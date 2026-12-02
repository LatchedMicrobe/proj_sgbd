<?php

$config = require __DIR__ . '/../config_db.php';

$conn = pg_connect($config);

if (!$conn) {
    die("Erreur de connexion à la base de données.");
}