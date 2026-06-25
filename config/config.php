<?php
// Minimal config - database credentials updated per user
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'zedcusxtech_db');
define('DB_USER', 'zedcusx');
define('DB_PASS', '123456');

$GLOBALS['pdo'] = null;
try {
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    $GLOBALS['pdo'] = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, $opts);
} catch (Exception $e) {
    // keep null - models will fallback to sample data
}
