<?php
// Usage: php scripts/create_admin.php
require __DIR__ . '/../config/config.php';

$username = 'admin';
$password = 'zed@666';
$is_super = 1; // default super admin

if (empty($GLOBALS['pdo'])) {
    echo "PDO not available. Ensure DB credentials in config.php are correct and DB exists.\n";
    exit(1);
}

// check existing
$stmt = $GLOBALS['pdo']->prepare('SELECT id FROM admins WHERE username = :u');
$stmt->execute([':u'=>$username]);
if ($stmt->fetch()) {
    echo "Admin user '$username' already exists.\n";
    exit(0);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $GLOBALS['pdo']->prepare('INSERT INTO admins (username, password_hash, is_super) VALUES (:u,:p,:s)');
$stmt->execute([':u'=>$username, ':p'=>$hash, ':s'=>$is_super]);
echo "Created admin user '$username'.\n";
