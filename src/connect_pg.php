<?php
// Configuration privée : locale ou sur le serveur pédagogique.
$configPath = __DIR__ . '/../config_db.php';
if (!is_file($configPath)) {
    $configPath = __DIR__ . '/../../config_db.php';
}
if (!is_readable($configPath)) {
    http_response_code(500);
    exit('Configuration de la base indisponible.');
}
$config = require $configPath;
$conn = @pg_connect($config);
if (!$conn) {
    http_response_code(500);
    exit('Erreur de connexion à la base de données.');
}
