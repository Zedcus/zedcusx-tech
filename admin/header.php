<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_admin();
$me = current_admin();
// include shared head (contains <html><head> and opens wrapper)
include __DIR__ . '/inc/head.php';
?>
<div class="admin-header">
  <div class="container navbar">
    <div class="brand">Admin — Zedcus<span class="neon-glow-text">X</span> <span class="tech-muted">Tech</span></div>
    <button class="menu-toggle" id="admin-menu-btn" aria-label="Toggle menu">
      <span></span>
      <span></span>
      <span></span>
    </button>
    <nav class="admin-nav" aria-label="Admin navigation">
      <a href="index.php" class="admin-nav-link">Dashboard</a>
      <a href="manage_courses.php" class="admin-nav-link">Courses</a>
      <a href="manage_resources.php" class="admin-nav-link">Resources</a>
      <a href="manage_posts.php" class="admin-nav-link">Posts</a>
      <a href="manage_services.php" class="admin-nav-link">Services</a>
      <?php if (is_super_admin()): ?><a href="manage_admins.php" class="admin-nav-link" style="border-color:gold;color:gold;">Admins</a><?php endif; ?>
      <a href="logout.php" class="btn btn-outline" style="padding: 6px 12px; font-size: 12px;">Logout (<?php echo htmlspecialchars($me['username']) ?>)</a>
    </nav>
  </div>
</div>
