<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_super_admin();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    if (!validate_csrf()) { $msg = 'Invalid token.'; }
    else {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        $s = isset($_POST['is_super']) ? 1 : 0;
        if ($u && $p) {
            $hash = password_hash($p, PASSWORD_DEFAULT);
            $stmt = $GLOBALS['pdo']->prepare('INSERT INTO admins (username, password_hash, is_super) VALUES (:u, :p, :s)');
            $stmt->execute([':u' => $u, ':p' => $hash, ':s' => $s]);
            $msg = "Admin created.";
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    // Prevent self-deletion
    if ((int)$_GET['delete'] !== current_admin()['id']) {
        $stmt = $GLOBALS['pdo']->prepare('DELETE FROM admins WHERE id = ?');
        $stmt->execute([(int)$_GET['delete']]);
        $msg = "Admin removed.";
    }
}

$admins = $GLOBALS['pdo']->query('SELECT id, username, is_super FROM admins ORDER BY id ASC')->fetchAll();
include __DIR__ . '/header.php';
?>

<div class="admin-content container">
<div class="section-title"><h2>Manage <span style="color:var(--accent)">Administrators</span></h2></div>

<div class="card" style="max-width: 600px; margin-bottom: 40px; text-align: left; align-items: stretch;">
    <h3>Add New Admin</h3>
    <?php if ($msg): ?>
        <div class="admin-message success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <form method="post" style="margin-top: 20px;">
        <?= csrf_field() ?>
        <input type="hidden" name="add_admin" value="1">
        <div class="admin-form-group">
            <label>Username</label>
            <input class="input" name="username" placeholder="Username" required>
        </div>
        <div class="admin-form-group">
            <label>Password</label>
            <input class="input" name="password" type="password" placeholder="Password" required>
        </div>
        <div class="admin-form-group">
            <label><input type="checkbox" name="is_super"> Super Admin Privileges</label>
        </div>
        <button class="btn btn-primary" style="width: 100%;">Create Admin Account</button>
    </form>
</div>

<div class="table-responsive">
    <table class="admin-table">
        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th style="text-align: right;">Action</th></tr></thead>
        <tbody>
            <?php foreach($admins as $a): ?>
            <tr>
                <td class="muted">#<?= $a['id'] ?></td>
                <td style="font-weight: 600;"><?= htmlspecialchars($a['username']) ?></td>
                <td>
                    <?php if($a['is_super']): ?>
                        <span class="badge" style="border-color: gold; color: gold;">SUPER ADMIN</span>
                    <?php else: ?>
                        <span class="badge">STAFF</span>
                    <?php endif; ?>
                </td>
                <td style="text-align: right;">
                    <?php if($a['id'] != current_admin()['id']): ?>
                        <a href="?delete=<?= $a['id'] ?>" onclick="return confirm('Delete admin?')" style="color:var(--error-red); font-size: 0.9rem;">Remove</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div>
<?php include __DIR__ . '/footer.php'; ?>