<?php
/**
 * Service Management
 * Allows admins to update pricing, descriptions, and sub-services.
 */
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_admin();

// Handle Deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (is_super_admin()) {
        $stmt = $GLOBALS['pdo']->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([(int)$_GET['delete']]);
        header("Location: manage_services.php?msg=Deleted");
        exit;
    } else {
        $msg = "Error: Only Super Admins can delete services.";
    }
}

// Handle Post Requests securely
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $msg = "Error: Invalid security token.";
    } elseif (isset($_POST['update_price'])) {
        // CLEANUP: Sanitize all inputs before database update
        $name = strip_tags(trim($_POST['name']));
        $price = (float)$_POST['price'];
        $desc = strip_tags(trim($_POST['description']));
        $subs = strip_tags(trim($_POST['subservices']));

        try {
            $stmt = $GLOBALS['pdo']->prepare("UPDATE services SET name = ?, price = ?, description = ?, subservices = ? WHERE id = ?");
            $stmt->execute([$name, $price, $desc, $subs, (int)$_POST['id']]);
            $msg = "Service updated successfully.";
        } catch (PDOException $e) {
            $msg = "Error updating service.";
            error_log("Service update error: " . $e->getMessage());
        }
    } elseif (isset($_POST['add_service'])) {
        $name = strip_tags(trim($_POST['name']));
        $price = (float)$_POST['price'];
        $desc = strip_tags(trim($_POST['description']));
        $subs = strip_tags(trim($_POST['subservices']));

        if ($name) {
            try {
                $stmt = $GLOBALS['pdo']->prepare("INSERT INTO services (name, price, description, subservices) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $price, $desc, $subs]);
                $msg = "New service added successfully.";
            } catch (PDOException $e) {
                $msg = "Error adding service.";
                error_log("Service add error: " . $e->getMessage());
            }
        }
    }
}

if (isset($_GET['msg'])) { $msg = htmlspecialchars($_GET['msg']); }
$services = $GLOBALS['pdo']->query("SELECT * FROM services")->fetchAll();
include __DIR__ . '/header.php';
?>

<div class="admin-content container">
    <div class="admin-section-header" style="margin-bottom: 2rem;">
        <h1>Manage <span style="color:var(--neon-glow)">Services</span></h1>
        <a href="requests.php" class="btn">View Client Requests</a>
    </div>
    
    <?php if(isset($msg)): ?>
        <div class="admin-message <?= (strpos($msg, 'Error') === 0) ? 'error' : 'success' ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card admin-card-alt" style="max-width: 600px; margin: 0 auto 3rem;">
        <h3>Add New Service</h3>
        <form method="post" style="margin-top: 15px;">
            <?= csrf_field(); ?>
            <div class="admin-form-group">
                <label>Service Name</label>
                <input class="input" name="name" placeholder="e.g. Web Development" required>
            </div>
            <div class="admin-form-group">
                <label>Starting Price (TZS)</label>
                <input class="input" name="price" type="number" step="0.01" value="0.00">
            </div>
            <div class="admin-form-group">
                <label>Description</label>
                <textarea class="input" name="description" style="height:60px;" placeholder="What do you offer?"></textarea>
            </div>
            <div class="admin-form-group">
                <label>Sub-services (comma separated)</label>
                <textarea class="input" name="subservices" style="height:80px;" placeholder="Feature 1, Feature 2, ..."></textarea>
            </div>
            <button class="btn btn-primary" name="add_service" style="width:100%">Add Service</button>
        </form>
    </div>

    <div class="cards" style="align-items: start;">
        <?php foreach($services as $s): ?>
        <div class="card admin-card-alt" style="border-left: 4px solid var(--neon-glow);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin:0;"><?= htmlspecialchars($s['name']) ?></h3>
                <?php if (is_super_admin()): ?>
                    <a href="?delete=<?= $s['id'] ?>" onclick="return confirm('Delete this service?')" style="color:var(--error-red); font-size: 0.85rem; font-weight: 600;">Delete</a>
                <?php endif; ?>
            </div>
            <form method="post" style="width: 100%;">
                <?= csrf_field(); ?>
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <div class="admin-form-group">
                    <label>Service Name</label>
                    <input class="input" name="name" value="<?= htmlspecialchars($s['name']) ?>">
                </div>
                <div class="admin-form-group">
                    <label>Starting Price (TZS)</label>
                    <input class="input" name="price" type="number" step="0.01" value="<?= htmlspecialchars($s['price']) ?>">
                </div>
                <div class="admin-form-group">
                    <label>Description</label>
                    <textarea class="input" name="description" style="height:60px;"><?= htmlspecialchars($s['description'] ?? '') ?></textarea>
                </div>
                <div class="admin-form-group">
                    <label>Sub-services (comma separated)</label>
                    <textarea class="input" name="subservices" style="height:80px;"><?= htmlspecialchars($s['subservices'] ?? '') ?></textarea>
                </div>
                <button class="btn btn-outline" name="update_price" style="width:100%">Update Service</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>