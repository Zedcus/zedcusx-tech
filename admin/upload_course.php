<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Category.php';
require_admin();
include __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!validate_csrf()) { $msg = 'Invalid session token.'; }
  else {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $youtube = trim($_POST['youtube_link'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $new_cat = trim($_POST['new_category'] ?? '');

    if ($title !== '') {
      if (!empty($GLOBALS['pdo'])) {
        if ($new_cat !== '') {
          $stmt = $GLOBALS['pdo']->prepare('SELECT id FROM categories WHERE name = :n AND type = "course" LIMIT 1');
          $stmt->execute([':n' => $new_cat]);
          $found = $stmt->fetch();
          if ($found) { $category_id = (int)$found['id']; }
          else {
            $stmt = $GLOBALS['pdo']->prepare('INSERT INTO categories (name, type) VALUES (:n, "course")');
            $stmt->execute([':n' => $new_cat]);
            $category_id = (int)$GLOBALS['pdo']->lastInsertId();
          }
        }
        $admin = current_admin();
        $status = (isset($_POST['save_draft']) && $_POST['save_draft']) ? 'draft' : 'published';
        $stmt = $GLOBALS['pdo']->prepare('INSERT INTO courses (title, description, youtube_link, status, created_by_admin_id, category_id) VALUES (:t,:d,:y,:s,:a,:c)');
        $stmt->execute([':t'=>$title, ':d'=>$desc, ':y'=>$youtube, ':s'=>$status, ':a'=>$admin['id'], ':c'=>$category_id]);
        $success = true;
        $msg = 'Course added.';
      } else {
        $msg = 'No DB configured — course not saved.';
      }
    } else {
      $msg = 'Please provide a title.';
    }
  }
}
?>

  <div class="section-title"><h2>Upload Course</h2></div>
  <div class="card">
    <?php if (isset($success)): ?>
      <div style="text-align:center; padding: 20px;">
        <h3 style="color:var(--admin-accent);">✓ Uploaded Successfully</h3>
        <p class="muted">The course has been added to the database.</p>
        <div style="margin-top:20px; display:flex; gap:10px; justify-content:center;">
          <a href="index.php" class="btn">Go to Dashboard</a>
          <a href="upload_course.php" class="btn" style="background:rgba(0,242,255,0.1); color:var(--admin-accent);">Add Another</a>
        </div>
      </div>
    <?php else: ?>
    <?php if (isset($msg)): ?><div class="muted"><?= $msg ?></div><?php endif; ?>
    <form method="post">
      <?php echo csrf_field(); ?>
      <input class="input" name="title" placeholder="Title" required />
      <textarea class="input" name="description" placeholder="Description"></textarea>
      <input class="input" name="youtube_link" placeholder="YouTube Link (Standard or Embed)" />
      <p class="muted" style="font-size:0.8rem; margin-top:-10px; margin-bottom:15px;">Tip: You can paste the URL directly from your browser's address bar.</p>
      <div style="margin:10px 0">
        <label>Select Category:
          <select name="category_id">
            <option value="">-- select existing --</option>
            <?php foreach (Category::all('course') as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <input class="input" name="new_category" placeholder="...or type a new category name to add it" />
      <div style="margin:10px 0"><label><input type="checkbox" name="save_draft" value="1"> Save as draft (editable until published)</label></div>
      <button class="btn">Upload</button>
    </form>
    <?php endif; ?>
  </div>

<?php include __DIR__ . '/footer.php';
