<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../app/models/Course.php';
require __DIR__ . '/../app/models/Category.php';
require_once __DIR__ . '/../app/helpers/security.php';

$q = strip_tags(trim($_GET['q'] ?? ''));
$cat = (isset($_GET['category']) && $_GET['category'] !== '') ? (int)$_GET['category'] : null;

$ip = $_SERVER['REMOTE_ADDR'] ?? 'anon';
if (($q || $cat) && !rate_limit_check('search_courses_' . $ip, 15, 60)) {
    $limit_error = "Too many search requests. Please wait a moment.";
    $courses = [];
} else {
    $courses = Course::search(['q' => $q, 'category' => $cat, 'limit' => 8]);
}

// SEO Meta Data for Courses
$page_title = "Advanced Learning Modules";
$meta_description = "Master modern tech skills with project-focused video courses designed to bridge the gap between theory and execution.";
$meta_keywords = "online coding courses, learn linux, security tutorials, programming for students, free tech education";

$categories = Category::all('course');
include __DIR__ . '/includes/header.php';
?>

  <div class="section-title">
    <h2>Advanced Learning Modules</h2>
    <p class="muted">Project-focused video courses designed to bridge the gap between theory and execution.</p>
  </div>
  <div class="search-wrapper">
    <form method="get" class="search-box">
      <!-- SECURITY: Max security sanitization for search input -->
      <input class="input" name="q" placeholder="What do you want to learn?" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" />
      <select name="category" class="input" style="max-width: 200px;">
        <option value="">All Categories</option>
        <?php foreach($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= ($cat == $c['id']) ? 'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn">Search</button>
    </form>
  </div>
  <?php if (isset($limit_error)): ?><p class="muted"><?= htmlspecialchars($limit_error) ?></p><?php endif; ?>
  <div class="cards">
    <?php if (empty($courses)): ?>
      <div class="card" style="grid-column: 1/-1; padding: 40px; text-align: center;">
        <p class="muted">We couldn't find any courses matching your request. Try a different search term or category!</p>
        <a href="learning.php" class="btn btn-cyan-outline" style="margin-top: 20px;">View All Courses</a>
      </div>
    <?php else: ?>
    <?php foreach($courses as $c): ?>
      <article class="card">
        <h3><?= htmlspecialchars($c['title']) ?></h3>
        <p class="muted"><?= htmlspecialchars($c['description']) ?></p>
        <?php if (!empty($c['youtube_link'])): ?>
          <div class="video-wrapper">
            <iframe 
              src="<?= htmlspecialchars(format_youtube_url($c['youtube_link'])) ?>" 
              title="YouTube video player"
              frameborder="0"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
              allowfullscreen>
            </iframe>
          </div>
        <?php endif; ?>
        <div class="video-footer">
          <span class="muted" style="font-size: 0.85rem; font-weight: 600;">ZedcusX Tech</span>
          <div class="g-ytsubscribe" data-channelid="UC_x5XG1OV2P6uYZ5JHSF17Q" data-layout="default" data-count="default"></div>
        </div>
      </article>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

<?php include __DIR__ . '/includes/footer.php';
