<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_admin();
require_once __DIR__ . '/../app/helpers/security.php';

$pdo = $GLOBALS['pdo'];
$msg = '';

// Handle Moderation Actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'approve') {
        $stmt = $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Comment approved.";
    } elseif ($_GET['action'] === 'delete') {
        if (is_super_admin()) {
            $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
            $stmt->execute([$id]);
            $msg = "Comment deleted.";
        } else {
            $msg = "Error: Only Super Admins can delete comments.";
        }
    }
}

$pending = $pdo->query("SELECT c.*, p.title as post_title FROM comments c JOIN posts p ON c.post_id = p.id WHERE c.status = 'pending' ORDER BY c.created_at DESC")->fetchAll();
$approved = $pdo->query("SELECT c.*, p.title as post_title FROM comments c JOIN posts p ON c.post_id = p.id WHERE c.status = 'approved' ORDER BY c.created_at DESC LIMIT 50")->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="admin-content">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
        <h1>Moderate <span style="color:var(--accent)">Comments</span></h1>
        <a href="manage_posts.php" class="btn">Back to Posts</a>
    </div>

    <?php if($msg): ?>
        <div class="admin-message success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <section>
        <h3 style="margin-bottom: 20px;">Pending Review (<?= count($pending) ?>)</h3>
        <?php if (empty($pending)): ?>
            <p class="muted">No comments awaiting approval.</p>
        <?php else: ?>
            <div class="cards" style="grid-template-columns: 1fr;">
                <?php foreach($pending as $c): ?>
                    <div class="card" style="text-align: left; align-items: stretch; border-left: 3px solid gold;">
                        <div style="display: flex; justify-content: space-between;">
                            <strong><?= htmlspecialchars($c['name']) ?></strong>
                            <span class="muted" style="font-size: 0.8rem;">On: <?= htmlspecialchars($c['post_title']) ?></span>
                        </div>
                        <p class="muted" style="margin: 10px 0;"><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
                        <div style="display: flex; gap: 10px;">
                            <a href="?action=approve&id=<?= $c['id'] ?>" class="btn" style="background: rgba(0,255,0,0.1); border-color: green; color: green;">Approve</a>
                            <?php if (is_super_admin()): ?>
                                <a href="?action=delete&id=<?= $c['id'] ?>" class="btn" style="background: rgba(255,0,0,0.1); border-color: var(--error-red); color: var(--error-red);">Delete</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section style="margin-top: 60px;">
        <h3 style="margin-bottom: 20px;">Approved Comments</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Post</th>
                    <th>Comment</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($approved as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td class="muted" style="font-size: 0.8rem;"><?= htmlspecialchars($c['post_title']) ?></td>
                        <td class="muted" style="font-size: 0.85rem;"><?= htmlspecialchars(substr($c['comment'], 0, 50)) ?>...</td>
                        <td style="text-align: right;">
                            <?php if (is_super_admin()): ?>
                                <a href="?action=delete&id=<?= $c['id'] ?>" style="color: var(--error-red); font-size: 0.85rem;">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?php include __DIR__ . '/footer.php'; ?>