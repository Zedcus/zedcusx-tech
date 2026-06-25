<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_admin();
require_once __DIR__ . '/../app/helpers/security.php';
require __DIR__ . '/../app/models/Course.php';

if (is_super_admin() && isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $GLOBALS['pdo']->prepare('DELETE FROM courses WHERE id = ?');
    $stmt->execute([(int)$_GET['delete']]);
    header('Location: manage_courses.php');
    exit;
}

$courses = Course::all('all');
include __DIR__ . '/header.php';
?>

<div class="admin-content container">
    <div class="admin-section-header" style="margin-bottom: 2rem;">
        <h1>Manage <span style="color:var(--accent)">Courses</span></h1>
        <a href="upload_course.php" class="btn">Add New Course</a>
    </div>

  <div class="cards" style="align-items: start;">
    <?php foreach($courses as $c): ?>
      <div class="card admin-card-alt">
        <div style="display:flex; justify-content: space-between; align-items: flex-start; margin-bottom:10px;">
            <h3 style="margin:0;"><?= htmlspecialchars($c['title']) ?></h3>
            <div style="display:flex; gap:5px;">
                <?php if($c['status'] === 'draft'): ?>
                    <span class="badge" style="background: #444; color: #fff; border:none;">DRAFT</span>
                <?php endif; ?>
                <span class="badge" style="font-size: 0.7rem;"><?= htmlspecialchars($c['category']) ?></span>
            </div>
        </div>
        <p class="muted"><?= htmlspecialchars(substr($c['description'], 0, 100)) ?>...</p>
        <p class="muted" style="font-size: 0.8rem;">Added: <?= date('M d, Y', strtotime($c['date_added'])) ?></p>
        
        <?php if (is_super_admin()): ?>
          <div style="margin-top: 15px; display:flex; gap:8px;"><a class="btn" href="edit_course.php?id=<?= $c['id'] ?>">Edit</a> <a class="btn" href="?delete=<?= $c['id'] ?>" onclick="return confirm('Delete this course?')" style="background:var(--error-red)">Delete</a></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

<?php include __DIR__ . '/footer.php';