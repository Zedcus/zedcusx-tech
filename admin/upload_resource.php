<?php

require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Category.php';
require_admin();
include __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!validate_csrf()) {
    $msg = 'Invalid session token.';
  } else {
  $title = trim($_POST['title'] ?? '');
  $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
  $new_cat = trim($_POST['new_category'] ?? '');
  if ($title === '') {
    $msg = 'Please provide a title.';
  } else {
    // basic file upload handling
    $uploadDir = __DIR__ . '/../public/downloads';
    if (!is_dir($uploadDir)) {@mkdir($uploadDir, 0755, true);} 
    $filePath = '';
    
    // Handle Resource File
    if (!empty($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
      $fname = basename($_FILES['file']['name']);
      $ext = pathinfo($fname, PATHINFO_EXTENSION);
      $target = $uploadDir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
      if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
        $filePath = '/downloads/' . basename($target);
      }
    }

    if (!empty($GLOBALS['pdo'])) {
      if ($new_cat !== '') {
        $stmt = $GLOBALS['pdo']->prepare('SELECT id FROM categories WHERE name = :n AND type = "resource" LIMIT 1');
        $stmt->execute([':n' => $new_cat]);
        $found = $stmt->fetch();
        if ($found) { $category_id = (int)$found['id']; }
        else {
          $stmt = $GLOBALS['pdo']->prepare('INSERT INTO categories (name, type) VALUES (:n, "resource")');
          $stmt->execute([':n' => $new_cat]);
          $category_id = (int)$GLOBALS['pdo']->lastInsertId();
        }
      }
      $admin = current_admin();
      $status = (isset($_POST['save_draft']) && $_POST['save_draft']) ? 'draft' : 'published';
      $stmt = $GLOBALS['pdo']->prepare('INSERT INTO resources (title, description, file_path, status, created_by_admin_id, category_id) VALUES (:t,:d,:f,:s,:a,:c)');
      $stmt->execute([':t'=>$title, ':d'=>($_POST['description'] ?? ''), ':f'=>$filePath, ':s'=>$status, ':a'=>$admin['id'], ':c'=>$category_id]);
      $success = true;
      $msg = 'Resource saved.';
    } else {
      $msg = 'Saved locally: ' . ($filePath ?: 'no file');
    }
  }
}
}
?>

  <div class="section-title"><h2>Upload Resource</h2></div>
  <div class="card">
    <?php if (isset($success)): ?>
      <div style="text-align:center; padding: 20px;">
        <h3 style="color:var(--admin-accent);">✓ Resource Uploaded</h3>
        <p class="muted">Your file and details have been saved successfully.</p>
        <div style="margin-top:20px; display:flex; gap:10px; justify-content:center;">
          <a href="index.php" class="btn">Go to Dashboard</a>
          <a href="upload_resource.php" class="btn" style="background:rgba(0,242,255,0.1); color:var(--admin-accent);">Add Another</a>
        </div>
      </div>
    <?php else: ?>
    <?php if (isset($msg)): ?><div class="muted"><?= $msg ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <input class="input" name="title" placeholder="Title" required />
      <textarea class="input" name="description" placeholder="Short description (optional)"></textarea>
      <div style="margin:10px 0">
        <label>Select Category:
          <select name="category_id">
            <option value="">-- select existing --</option>
            <?php foreach (Category::all('resource') as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <input class="input" name="new_category" placeholder="...or type a new category name to add it" />
      <div style="margin-bottom:15px;"><label class="muted">Resource File:</label><br><input type="file" name="file" required /></div>
      <div style="margin:10px 0"><label><input type="checkbox" name="save_draft" value="1"> Save as draft (editable until published)</label></div>
      <button class="btn">Upload</button>
    </form>
    <?php endif; ?>
  </div>

<?php include __DIR__ . '/footer.php';
