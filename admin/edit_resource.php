<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Category.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: manage_resources.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!validate_csrf()) { $msg = 'Invalid session token.'; }
  else {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $file_path = trim($_POST['file_path'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $new_cat = trim($_POST['new_category'] ?? '');

    if ($title !== '') {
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
        $status = (isset($_POST['save_draft']) && $_POST['save_draft']) ? 'draft' : 'published';
        $stmt = $GLOBALS['pdo']->prepare('UPDATE resources SET title = :t, description = :d, file_path = :f, status = :s, category_id = :c WHERE id = :id');
        $stmt->execute([':t'=>$title, ':d'=>$desc, ':f'=>$file_path, ':s'=>$status, ':c'=>$category_id, ':id'=>$id]);
        $msg = 'Resource updated.';
      } else {
        $msg = 'No DB configured — resource not updated.';
      }
    } else {
      $msg = 'Please provide a title.';
    }
  }
}

// fetch resource data
$resource = null;
if (!empty($GLOBALS['pdo'])) {
  $stmt = $GLOBALS['pdo']->prepare('SELECT r.*, cat.name as category FROM resources r LEFT JOIN categories cat ON r.category_id = cat.id WHERE r.id = :id LIMIT 1');
  $stmt->execute([':id' => $id]);
  $resource = $stmt->fetch();
}

if (!$resource) { header('Location: manage_resources.php'); exit; }

include __DIR__ . '/header.php';
?>

  <div class="section-title"><h2>Edit Resource: <?= htmlspecialchars($resource['title']) ?></h2></div>
  <div class="card">
    <?php if (isset($msg)): ?><div class="muted"><?= $msg ?></div><?php endif; ?>
    <form method="post">
      <?php echo csrf_field(); ?>
      <input class="input" name="title" placeholder="Title" value="<?= htmlspecialchars($resource['title']) ?>" required />
      <textarea class="input" name="description" placeholder="Description"><?= htmlspecialchars($resource['description']) ?></textarea>
      <input class="input" name="file_path" placeholder="File path or URL" value="<?= htmlspecialchars($resource['file_path']) ?>" />
      <div style="margin:10px 0">
        <label>Select Category:
          <select name="category_id">
            <option value="">-- select existing --</option>
            <?php foreach (Category::all('resource') as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= ($resource['category_id'] == $cat['id']) ? 'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <input class="input" name="new_category" placeholder="...or type a new category name to add it" />
      <div style="margin:10px 0"><label><input type="checkbox" name="save_draft" value="1" <?= ($resource['status'] === 'draft') ? 'checked':'' ?>> Save as draft</label></div>
      <div style="display:flex; gap:10px;">
        <button class="btn">Save</button>
      </div>
    </form>
  </div>

<?php include __DIR__ . '/footer.php';
