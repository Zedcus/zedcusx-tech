<?php
require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';

$error = '';

// If already logged in, go to dashboard
if (current_admin()) {
    header('Location: index.php');
    exit;
}

// rate limit per IP
$ip = $_SERVER['REMOTE_ADDR'] ?? 'anon';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!rate_limit_check('login_' . $ip, 6, 300)) {
    $error = 'Too many attempts. Try again later.';
  } elseif (!validate_csrf()) {
    $error = 'Invalid session token.';
  } else {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if (empty($GLOBALS['pdo'])) {
      $error = 'Database connection not available. Please check config.php and database server.';
    }
    // Only attempt login if PDO is available
    elseif (admin_login($u, $p)) {
      header('Location: index.php');
      exit;
    } else {
      $error = 'Invalid credentials';
    }
  }
}

// Include admin head (no public nav)
include __DIR__ . '/inc/head.php';
?>
<div class="auth-container">
  <div class="auth-card">
    <div class="section-title" style="text-align:center;"><h2>Admin Login</h2></div>
    <p class="muted" style="text-align:center;margin-bottom:2rem;">Access the ZedcusX Tech management portal.</p>
    
    <div class="card">
      <?php if ($error): ?>
          <div class="admin-message error"><?php echo htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="admin-form-group">
          <input class="input" name="username" placeholder="Username" required />
          <input class="input" name="password" placeholder="Password" type="password" required style="margin-top:12px;" />
        </div>
        <button class="btn btn-primary" style="width:100%;">Sign In</button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/footer.php';
