<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_admin();
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Post.php';

$pdo = $GLOBALS['pdo'] ?? null;
$error = null;
$posts = [];

if ($pdo) {
    if (is_super_admin() && isset($_GET['delete']) && is_numeric($_GET['delete'])) {
        try {
            $stmt = $pdo->prepare('DELETE FROM posts WHERE id = ?');
            $stmt->execute([(int)$_GET['delete']]);
            header('Location: manage_posts.php?msg=Deleted');
            exit;
        } catch (Exception $e) {
            $error = "Failed to delete post: " . $e->getMessage();
        }
    }

    try {
        $posts = Post::all(['status' => 'all']);
    } catch (Exception $e) {
        $error = "Failed to fetch posts: " . $e->getMessage();
    }
} else {
    $error = "Database connection is not available. Please check config.php.";
}
include __DIR__ . '/header.php';
?>

<div class="admin-content">
    <div class="admin-section-header" style="margin-bottom: 2rem;">
        <h1>Manage <span style="color:var(--accent)">Blog Posts</span></h1>
        <div style="display:flex; gap:10px;">
            <a href="manage_comments.php" class="btn">Manage Comments</a>
            <a href="upload_post.php" class="btn btn-primary">Add New Post</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="admin-message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['msg'])): ?>
        <div class="admin-message success"><?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>

    <div class="cards">
        <?php foreach($posts as $p): ?>
            <div class="card admin-card-alt">
                <div style="display:flex; justify-content: space-between; align-items: center; width: 100%;">
                    <h3 style="margin:0;"><?= htmlspecialchars($p['title']) ?></h3>
                    <div>
                        <?php if($p['status'] === 'draft'): ?>
                            <span class="badge" style="background: #444;">DRAFT</span>
                        <?php endif; ?>
                        <?php if(!empty($p['category_name'])): ?>
                            <span class="badge" style="font-size: 0.7rem; background: rgba(0,242,255,0.1); padding: 4px 8px; border-radius: 4px; color: var(--accent);"><?= htmlspecialchars($p['category_name']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($p['image_path']): ?>
                    <img src="<?= htmlspecialchars($p['image_path']) ?>" alt="Post Image" style="max-width: 100%; height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 10px;">
                <?php endif; ?>
                <p class="muted"><?= htmlspecialchars(substr(strip_tags($p['content']), 0, 100)) ?>...</p>
                <div style="display: flex; gap: 15px; margin: 10px 0; font-size: 0.8rem;" class="muted">
                    <span><i class="fas fa-thumbs-up" style="color:var(--accent)"></i> <?= (int)($p['likes'] ?? 0) ?> Likes</span>
                    <span><i class="fas fa-comment" style="color:var(--accent)"></i> <?= (int)($p['comment_count'] ?? 0) ?> Comments</span>
                </div>
                <div class="muted" style="font-size: 0.8rem; display: flex; justify-content: space-between; width: 100%;">
                    <span>By ZedcusX</span>
                    <span><?= date('M d, Y', strtotime($p['created_at'])) ?></span>
                </div>
                
                <div style="margin-top: 15px; display:flex; gap:8px;">
                    <a class="btn" href="edit_post.php?id=<?= $p['id'] ?>">Edit</a>
                    <?php if (is_super_admin()): ?>
                        <a class="btn" href="?delete=<?= $p['id'] ?>" 
                           onclick="return confirm('Delete this post permanently?')" 
                           style="background:var(--error-red)">Delete</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>