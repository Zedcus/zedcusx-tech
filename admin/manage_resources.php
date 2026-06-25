<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_admin();
require_once __DIR__ . '/../app/helpers/security.php';
require __DIR__ . '/../app/models/Resource.php';

if (is_super_admin() && isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $GLOBALS['pdo']->prepare('DELETE FROM resources WHERE id = ?');
    $stmt->execute([(int)$_GET['delete']]);
    header('Location: manage_resources.php');
    exit;
}

$resources = Resource::all('all');
include __DIR__ . '/header.php';
?>

<div class="admin-content container">
    <div class="admin-section-header" style="margin-bottom: 2rem;">
        <h1>Manage <span style="color:var(--accent)">Resources</span></h1>
        <a href="upload_resource.php" class="btn">Add New Resource</a>
    </div>

  <div class="cards">
    <?php foreach($resources as $r): ?>
      <div class="card admin-card-alt">
        <div style="display:flex; justify-content: space-between; align-items: flex-start; margin-bottom:10px; width: 100%;">
            <h3 style="margin:0;"><?= htmlspecialchars($r['title']) ?></h3>
            <div style="display:flex; gap:5px;">
                <?php if($r['status'] === 'draft'): ?>
                    <span class="badge" style="background: #444; color: #fff; border:none;">DRAFT</span>
                <?php endif; ?>
                <span class="badge" style="font-size: 0.7rem;"><?= htmlspecialchars($r['category']) ?></span>
            </div>
        </div>
        <p class="muted"><?= htmlspecialchars($r['description']) ?></p>
        <div style="display:flex; gap: 20px; font-size: 0.8rem;" class="muted">
            <small>Downloads: <?= (int)$r['downloads'] ?></small>
            <small>Uploaded: <?= date('M d, Y', strtotime($r['date_uploaded'])) ?></small>
        </div>
        <?php if (is_super_admin()): ?>
          <div style="margin-top: 15px; display:flex; gap:8px;">
            <a class="btn" href="edit_resource.php?id=<?= $r['id'] ?>">Edit</a> 
            <a class="btn" href="?delete=<?= $r['id'] ?>" onclick="return confirm('Delete this resource?')" style="background:var(--error-red)">Delete</a>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

<?php include __DIR__ . '/footer.php';