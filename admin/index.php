<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require __DIR__ . '/header.php';
require_once __DIR__ . '/../app/models/Post.php';

$pdo = $GLOBALS['pdo'] ?? null;
$counts = ['courses' => 0, 'resources' => 0, 'services' => 0, 'requests' => 0, 'posts' => 0, 'comments' => 0];
$top_liked = [];
$top_commented = [];
$recent_visitors = [];

try {
    if ($pdo) {
        $counts['courses']   = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
        $counts['resources'] = (int)$pdo->query('SELECT COUNT(*) FROM resources')->fetchColumn();
        $counts['services']  = (int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
        $counts['requests']  = (int)$pdo->query('SELECT COUNT(*) FROM service_requests')->fetchColumn();
        $counts['posts']     = (int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
        $counts['comments']  = (int)$pdo->query('SELECT COUNT(*) FROM comments WHERE status = "approved"')->fetchColumn();

        $top_liked     = $pdo->query("SELECT title, likes FROM posts ORDER BY likes DESC LIMIT 3")->fetchAll();
        $top_commented = $pdo->query("SELECT p.title, COUNT(c.id) as count FROM posts p LEFT JOIN comments c ON p.id = c.post_id AND c.status = 'approved' GROUP BY p.id ORDER BY count DESC LIMIT 3")->fetchAll();
        $recent_visitors = $pdo->query("SELECT ip, path, created_at FROM visitors ORDER BY created_at DESC LIMIT 5")->fetchAll();
    }
} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

require_once __DIR__ . '/../app/helpers/analytics.php';
$vis = get_visit_summary(5);
?>

<div class="admin-content container">
  <div class="section-title">
    <h2>Admin Dashboard</h2>
    <p class="muted">Welcome to the ZedcusX Tech management portal.</p>
  </div>

  <div class="cards">
    <div class="card">
      <h3>Content Overview</h3>
      <p class="muted">Quick counts of items in the system.</p>
      <ul class="muted" style="list-style:none; padding:0; text-align:left; width:100%; margin-top: 15px;">
        <li style="padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.05);"><i class="fas fa-graduation-cap" style="color:var(--accent); margin-right:10px; width: 20px;"></i> Courses: <strong style="float:right;"><?= $counts['courses'] ?></strong></li>
        <li style="padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.05);"><i class="fas fa-file-alt" style="color:var(--accent); margin-right:10px; width: 20px;"></i> Resources: <strong style="float:right;"><?= $counts['resources'] ?></strong></li>
        <li style="padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.05);"><i class="fas fa-tools" style="color:var(--accent); margin-right:10px; width: 20px;"></i> Services: <strong style="float:right;"><?= $counts['services'] ?></strong></li>
        <li style="padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.05);"><i class="fas fa-blog" style="color:var(--accent); margin-right:10px; width: 20px;"></i> Blog Posts: <strong style="float:right;"><?= $counts['posts'] ?></strong></li>
        <li style="padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.05);"><i class="fas fa-comments" style="color:var(--accent); margin-right:10px; width: 20px;"></i> Comments: <strong style="float:right;"><?= $counts['comments'] ?></strong></li>
        <li style="padding:10px 0; color:var(--accent); font-weight:bold;"><i class="fas fa-envelope-open-text" style="margin-right:10px; width: 20px;"></i> New Requests: <span style="float:right;"><?= $counts['requests'] ?></span></li>
      </ul>
    </div>

    <div class="card">
      <h3>Engagement Analysis</h3>
      <div class="muted" style="text-align: left; font-size: 0.85rem;">
        <p style="color: var(--accent); margin-bottom: 5px;"><strong>Most Liked:</strong></p>
        <ul style="margin-bottom: 15px; padding-left: 15px;">
            <?php foreach($top_liked as $p): ?>
                <li><?= htmlspecialchars(substr($p['title'], 0, 30)) ?>... (<?= $p['likes'] ?>)</li>
            <?php endforeach; ?>
        </ul>
        
        <p style="color: var(--accent); margin-bottom: 5px;"><strong>Most Active (Comments):</strong></p>
        <ul style="padding-left: 15px;">
            <?php foreach($top_commented as $p): ?>
                <li><?= htmlspecialchars(substr($p['title'], 0, 30)) ?>... (<?= $p['count'] ?>)</li>
            <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="card">
      <h3>Visitor Analytics (5d)</h3>
      <p class="muted">Total visits (7d): <strong><?= $vis['total'] ?></strong></p>
      <div class="table-responsive" style="border:none; margin-top: 15px;">
        <table class="admin-table" style="min-width: unset;">
          <thead><tr><th style="padding: 8px;">Date</th><th style="text-align:right; padding: 8px;">Visits</th></tr></thead>
          <tbody style="background: transparent;">
          <?php foreach ($vis['by_day'] as $day => $count): ?>
            <tr><td><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></td><td style="text-align:right"><?= (int)$count ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3>Recent Visitors (Last 5)</h3>
      <div class="table-responsive" style="border:none; margin-top: 15px;">
        <table class="admin-table" style="min-width: unset; font-size: 0.85rem;">
          <thead><tr><th style="padding: 8px;">IP</th><th style="padding: 8px;">Path</th><th style="text-align:right; padding: 8px;">Time</th></tr></thead>
          <tbody style="background: transparent;">
          <?php foreach ($recent_visitors as $v): ?>
            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);"><td><?= htmlspecialchars($v['ip']) ?></td><td><?= htmlspecialchars($v['path']) ?></td><td style="text-align:right"><?= date('H:i', strtotime($v['created_at'])) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/footer.php';