<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../app/models/Resource.php';
require __DIR__ . '/../app/models/Category.php';
require_once __DIR__ . '/../app/helpers/security.php';

$q = strip_tags(trim($_GET['q'] ?? ''));
$cat = (isset($_GET['category']) && $_GET['category'] !== '') ? (int)$_GET['category'] : null;

$ip = $_SERVER['REMOTE_ADDR'] ?? 'anon';
if (($q || $cat) && !rate_limit_check('search_resources_' . $ip, 15, 60)) {
    $limit_error = "Too many search requests. Please wait a moment.";
    $resources = [];
} else {
$resources = Resource::search(['q'=>$q, 'category'=>$cat]);
}

// SEO Meta Data for Resources
$page_title = "Academic Resource Library";
$meta_description = "Download past papers, cheatsheets, and essential documentation to excel in your studies. Curated for student success.";
$meta_keywords = "study materials, past papers download, technical documentation, student resources library";

$categories = Category::all('resource');
include __DIR__ . '/includes/header.php';
?>

  <div class="section-title">
    <h2>Resource Library</h2>
    <p class="muted">Download past papers, cheatsheets, and essential documentation.</p>
  </div>
  <div class="search-wrapper animate-up delay-2">
    <form method="get" class="search-box">
      <!-- SECURITY: Using ENT_QUOTES and UTF-8 for max input security -->
      <input class="input" name="q" placeholder="Search resources..." value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" />
      <select name="category" class="input" style="cursor:pointer; flex: 1; max-width: 200px;">
        <option value="">All Categories</option>
        <?php foreach($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= ($cat == $c['id']) ? 'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-neon">SEARCH</button>
    </form>
  </div>
  <?php if (isset($limit_error)): ?><p class="muted"><?= htmlspecialchars($limit_error) ?></p><?php endif; ?>
  <div class="resource-grid reveal-on-scroll">
    <?php if (empty($resources)): ?>
      <div class="card" style="grid-column: 1/-1; padding: 40px; text-align: center;">
        <p class="muted">No resources found matching "<?= htmlspecialchars($q) ?>".</p>
        <a href="resources.php" class="btn btn-royal-outline" style="margin-top: 20px;">Clear Filters</a>
      </div>
    <?php else: ?>
    <?php foreach($resources as $r): ?>
      <div class="card resource-card-horizontal">
        <div class="resource-preview">
           <!-- Placeholder shown on mobile or when loading -->
           <div class="placeholder-center"><i class="fas fa-file-pdf fa-3x"></i></div>
           <?php if (!empty($r['file_path']) && str_ends_with(strtolower($r['file_path']), '.pdf')): ?>
             <div class="pdf-viewer-wrapper">
               <iframe src="<?= htmlspecialchars($r['file_path']) ?>"></iframe>
             </div>
           <?php endif; ?>
        </div>
        <div class="resource-info">
            <h3><?= htmlspecialchars($r['title']) ?></h3>
            <p class="muted"><?= htmlspecialchars($r['description']) ?></p>
            <div class="actions">
                <a class="btn btn-royal-outline" href="<?= htmlspecialchars($r['file_path']) ?>" target="_blank">View</a>
                <a class="btn btn-royal-outline btn-download" href="<?= htmlspecialchars($r['file_path']) ?>" download>Download</a>
            </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

<?php include __DIR__ . '/includes/footer.php';
