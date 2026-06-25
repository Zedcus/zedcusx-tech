<?php
// Run this from project root: php scripts/install_schema.php
require __DIR__ . '/../config/config.php';

$sqlFile = __DIR__ . '/../config/schema.sql';
if (!file_exists($sqlFile)) {
    echo "schema.sql not found at $sqlFile\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    echo "Failed to read schema.sql\n";
    exit(1);
}

$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;

$mysqli = new mysqli($host, $user, $pass);
if ($mysqli->connect_error) {
    echo "MySQL connection failed: " . $mysqli->connect_error . "\n";
    exit(1);
}

// multi_query to execute CREATE DATABASE and table creation
if ($mysqli->multi_query($sql)) {
    do {
        if ($res = $mysqli->store_result()) {
            $res->free();
        }
    } while ($mysqli->more_results() && $mysqli->next_result());
    echo "Schema executed.\n";
} else {
    echo "Failed to execute schema: " . $mysqli->error . "\n";
    exit(1);
}

$mysqli->close();

echo "Done. If you see errors about permissions, ensure the MySQL user '".DB_USER."' has CREATE/ALTER privileges.\n";
