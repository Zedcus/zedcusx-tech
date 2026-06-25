<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../config/config.php';
require_admin();

// Use the standard admin header for consistent layout and connection
include __DIR__ . '/header.php';

// Handle Deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (is_super_admin()) {
        $stmt = $GLOBALS['pdo']->prepare("DELETE FROM service_requests WHERE id = ?");
        $stmt->execute([(int)$_GET['delete']]);
        header("Location: requests.php?msg=Deleted");
        exit;
    } else {
        $error = "Error: Only Super Admins can delete requests.";
    }
}

// Fetch Requests
try {
    $pdo = $GLOBALS['pdo'] ?? null;
    $requests = $pdo ? $pdo->query("SELECT * FROM service_requests ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC) : [];
    if (!$pdo) $error = "Database connection not available.";
} catch (Exception $e) {
    $requests = [];
    $error = "Unable to fetch requests at this time.";
}
?>

<div class="admin-content container">
    <header class="admin-section-header">
        <h1>Service <span style="color: var(--accent);">Requests</span></h1>
        <a href="manage_services.php" class="btn">Manage Services</a>
    </header>

    <?php if (isset($error)): ?>
        <div class="admin-message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($requests)): ?>
        <p class="muted">No service requests found yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Service</th>
                        <th>WhatsApp</th>
                        <th>Preferred Time</th>
                        <th>Details</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td class="muted" style="font-size: 0.85rem;">
                                <?= date('Y-m-d H:i', strtotime($r['created_at'])) ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($r['name']) ?></strong><br>
                                <span style="font-size: 0.8rem; color: var(--accent);"><?= htmlspecialchars($r['email']) ?></span>
                            </td>
                            <td>
                                <span class="badge" style="font-size: 0.8rem;">
                                    <?= htmlspecialchars($r['service_type']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="https://wa.me/255<?= ltrim($r['whatsapp_number'], '0') ?>" target="_blank" style="color: var(--accent); font-weight: 600;">
                                    <?= htmlspecialchars($r['whatsapp_number']) ?>
                                </a>
                            </td>
                            <td>
                                <?= htmlspecialchars($r['preferred_time'] ?? 'Anytime') ?>
                            </td>
                            <td style="max-width: 300px;">
                                <div style="font-size: 0.9rem; max-height: 60px; overflow-y: auto;">
                                    <?= nl2br(htmlspecialchars($r['details'])) ?>
                                </div>
                            </td>
                            <td>
                                <?php if (is_super_admin()): ?>
                                    <a href="?delete=<?= $r['id'] ?>" 
                                       onclick="return confirm('Are you sure you want to delete this request?')" 
                                       style="color: #ff4d4f; text-decoration: none; font-size: 0.9rem;">
                                       Delete
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>