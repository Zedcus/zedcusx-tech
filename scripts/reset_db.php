<?php
/**
 * Database Synchronization Script
 * Aligns the database schema with the latest lead-generation and tech service adjustments.
 */
require __DIR__ . '/../config/config.php';

// SECURITY: Prevent web access to this script. It should only run via terminal.
if (php_sapi_name() !== 'cli') {
    die("Access Denied: This script can only be run from the command line.");
}

if (empty($GLOBALS['pdo'])) {
    die("Error: Database connection not available. Check config.php.\n");
}

$pdo = $GLOBALS['pdo'];

/**
 * Helper to add a column if it doesn't exist
 */
function add_column_if_missing($pdo, $table, $column, $definition) {
    $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE `$table` ADD `$column` $definition");
        echo "[+] Added column `$column` to `$table`.\n";
    }
}

/**
 * Helper to drop a column if it exists
 */
function drop_column_if_exists($pdo, $table, $column) {
    $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($stmt->rowCount() > 0) {
        $pdo->exec("ALTER TABLE `$table` DROP COLUMN `$column` ");
        echo "[-] Dropped unnecessary column `$column` from `$table`.\n";
    }
}

echo "Starting database synchronization...\n";

try {
    // 1. Sync Services Table (Ensure price is present for 'Starting at' display)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `services` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    add_column_if_missing($pdo, 'services', 'price', "DECIMAL(10, 2) DEFAULT 0.00 AFTER `name` ");
    add_column_if_missing($pdo, 'services', 'description', "TEXT AFTER `price` ");
    add_column_if_missing($pdo, 'services', 'icon_class', "VARCHAR(50) DEFAULT 'fas fa-cogs' AFTER `description` ");
    add_column_if_missing($pdo, 'services', 'subservices', "TEXT AFTER `icon_class` ");

    // 2. Sync Service Requests Table (Lead generation model)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `service_requests` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Add new required columns
    add_column_if_missing($pdo, 'service_requests', 'name', "VARCHAR(255) NOT NULL AFTER `id` ");
    add_column_if_missing($pdo, 'service_requests', 'email', "VARCHAR(255) NOT NULL AFTER `name` ");
    add_column_if_missing($pdo, 'service_requests', 'service_type', "VARCHAR(255) NOT NULL AFTER `email` ");
    add_column_if_missing($pdo, 'service_requests', 'whatsapp_number', "VARCHAR(20) NOT NULL AFTER `service_type` ");
    add_column_if_missing($pdo, 'service_requests', 'preferred_time', "VARCHAR(100) AFTER `whatsapp_number` ");
    add_column_if_missing($pdo, 'service_requests', 'details', "TEXT AFTER `preferred_time` ");

    // Remove old payment-related and legacy columns
    $to_drop = [
        'amount', 'phone_number', 'provider', 'payment_status', 
        'service_id', 'requester_name', 'phone', 'location', 'status'
    ];
    foreach ($to_drop as $col) {
        drop_column_if_exists($pdo, 'service_requests', $col);
    }

    // 3. Ensure Categories exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(150) NOT NULL UNIQUE,
        `type` VARCHAR(32) NOT NULL DEFAULT 'general',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. Ensure Visitors exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `visitors` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `path` VARCHAR(1024) NOT NULL,
        `ip` VARCHAR(45),
        `user_agent` VARCHAR(1024),
        `referer` VARCHAR(1024),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 5. Ensure Courses and Resources follow standard schema
    // (These are usually handled by schema.sql, but we ensure they are clean here)
    add_column_if_missing($pdo, 'courses', 'status', "VARCHAR(32) NOT NULL DEFAULT 'published'");
    add_column_if_missing($pdo, 'resources', 'status', "VARCHAR(32) NOT NULL DEFAULT 'published'");
    add_column_if_missing($pdo, 'courses', 'youtube_link', "VARCHAR(512)");
    add_column_if_missing($pdo, 'resources', 'file_path', "VARCHAR(1024)");

    // 6. Ensure Posts table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `posts` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    add_column_if_missing($pdo, 'posts', 'title', "VARCHAR(255) NOT NULL AFTER `id` ");
    add_column_if_missing($pdo, 'posts', 'content', "TEXT NOT NULL AFTER `title` ");
    add_column_if_missing($pdo, 'posts', 'category_id', "INT UNSIGNED NULL AFTER `content` ");
    add_column_if_missing($pdo, 'posts', 'image_path', "VARCHAR(255) DEFAULT NULL AFTER `category_id` ");
    add_column_if_missing($pdo, 'posts', 'status', "VARCHAR(32) NOT NULL DEFAULT 'published' AFTER `image_path` ");
    add_column_if_missing($pdo, 'posts', 'likes', "INT DEFAULT 0 AFTER `status` ");
    add_column_if_missing($pdo, 'posts', 'comment_closed', "TINYINT(1) DEFAULT 0 AFTER `likes` ");
    add_column_if_missing($pdo, 'posts', 'created_by_admin_id', "BIGINT UNSIGNED NULL AFTER `status` ");

    // 7. Ensure Comments table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `comments` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `post_id` INT UNSIGNED NOT NULL,
        `name` VARCHAR(100) NOT NULL,
        `comment` TEXT NOT NULL,
        `status` ENUM('pending', 'approved') DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`post_id`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Cleanup: Remove misplaced column if it exists in comments
    drop_column_if_exists($pdo, 'comments', 'comment_closed');

    echo "\n[SUCCESS] Database adjustment complete. The schema now matches your code perfectly.\n";
} catch (Exception $e) {
    echo "\n[ERROR] Sync failed: " . $e->getMessage() . "\n";
    exit(1);
}