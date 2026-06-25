<?php
/**
 * Authentication Helper
 * Handles session management, admin login/logout, and access control.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// SECURITY: Session timeout limit in seconds (30 minutes) to prevent abandoned session hijacking
define('SESSION_TIMEOUT', 1800);

/**
 * Authenticate an admin user.
 * Uses password_verify for secure hashing.
 */
function admin_login(string $username, string $password): bool {
    if (empty($GLOBALS['pdo'])) return false;
    $stmt = $GLOBALS['pdo']->prepare('SELECT id, username, password_hash, is_super FROM admins WHERE username = :u LIMIT 1');
    $stmt->execute([':u'=>$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return false;
    if (!password_verify($password, $row['password_hash'])) return false;
    
    // Prevent Session Fixation by regenerating ID on login
    session_regenerate_id(true);

    // Set last activity timestamp for expiration logic
    $_SESSION['last_activity'] = time();
    
    $_SESSION['admin'] = ['id' => $row['id'], 'username'=> $row['username'], 'is_super'=>(bool)$row['is_super']];
    return true;
}

function admin_logout(): void {
    // SECURITY: Clear all admin-related session data
    unset($_SESSION['admin']);
    unset($_SESSION['last_activity']);
}

function current_admin(): ?array {
    return $_SESSION['admin'] ?? null;
}

function require_admin(): void {
    // 1. Check if logged in
    if (empty($_SESSION['admin']) || empty($_SESSION['last_activity'])) {
        if (basename($_SERVER['SCRIPT_NAME']) === 'login.php') return;
        
        admin_logout(); // Clear inconsistent session data to prevent redirect loops
        header('Location: login.php');
        exit;
    }
    
    // 2. Check for session expiration
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        admin_logout();
        header('Location: login.php');
        exit;
    }

    // 3. Update activity timestamp
    $_SESSION['last_activity'] = time();
}

function require_super_admin(): void {
    require_admin();
    if (!is_super_admin()) {
        header('Location: index.php');
        exit;
    }
}

function is_super_admin(): bool {
    return !empty($_SESSION['admin']['is_super']);
}
