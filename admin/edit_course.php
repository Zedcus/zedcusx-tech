<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Category.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: manage_courses.php'); exit; }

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
        $status = (isset($_POST['save_draft']) && $_POST['save_draft']) ? 'draft' : 'published';
        $stmt = $GLOBALS['pdo']->prepare('UPDATE courses SET title = :t, description = :d, youtube_link = :y, status = :s, category_id = :c WHERE id = :id');
        $stmt->execute([':t'=>$title, ':d'=>$desc, ':y'=>$youtube, ':s'=>$status, ':c'=>$category_id, ':id'=>$id]);
        $msg = 'Course updated.';
      } else {
        $msg = 'No DB configured — course not updated.';
      }
    } else {
      $msg = 'Please provide a title.';
    }
  }
}

// fetch course data
$course = null;
if (!empty($GLOBALS['pdo'])) {
  $stmt = $GLOBALS['pdo']->prepare('SELECT c.*, cat.name as category FROM courses c LEFT JOIN categories cat ON c.category_id = cat.id WHERE c.id = :id LIMIT 1');
  $stmt->execute([':id' => $id]);
  $course = $stmt->fetch();
}

if (!$course) { header('Location: manage_courses.php'); exit; }

include __DIR__ . '/header.php';
?>

  <div class="section-title"><h2>Edit Course: <?= htmlspecialchars($course['title']) ?></h2></div>
  <div class="card">
    <?php if (isset($msg)): ?><div class="muted"><?= $msg ?></div><?php endif; ?>
    <form method="post">
      <?php echo csrf_field(); ?>
      <input class="input" name="title" placeholder="Title" value="<?= htmlspecialchars($course['title']) ?>" required />
      <textarea class="input" name="description" placeholder="Description"><?= htmlspecialchars($course['description']) ?></textarea>
      <input class="input" name="youtube_link" placeholder="YouTube Link (Standard or Embed)" value="<?= htmlspecialchars($course['youtube_link']) ?>" />
      <div style="margin:10px 0">
        <label>Select Category:
          <select name="category_id">
            <option value="">-- select existing --</option>
            <?php foreach (Category::all('course') as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= ($course['category_id'] == $cat['id']) ? 'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <input class="input" name="new_category" placeholder="...or type a new category name to add it" />
      <div style="margin:10px 0"><label><input type="checkbox" name="save_draft" value="1" <?= ($course['status'] === 'draft') ? 'checked':'' ?>> Save as draft</label></div>
      <div style="display:flex; gap:10px;">
        <button class="btn">Save</button>
      </div>
    </form>
  </div>

<?php include __DIR__ . '/footer.php';
