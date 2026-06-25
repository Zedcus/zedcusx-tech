<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Category.php';
require_admin();

$pdo = $GLOBALS['pdo'] ?? null;
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) { $msg = 'Invalid token.'; }
    elseif (!$pdo) { $msg = 'Database connection error.'; }
    else {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $new_cat = trim($_POST['new_category'] ?? '');
        $comment_closed = isset($_POST['comment_closed']) ? 1 : 0;
        $status = isset($_POST['save_draft']) ? 'draft' : 'published';
        $admin = current_admin();
        $image_path = null;

        // If a new category name is provided, create it or find its ID
        if ($new_cat !== '') {
            $stmt = $pdo->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(:n) AND type = "blog" LIMIT 1');
            $stmt->execute([':n' => $new_cat]);
            $found = $stmt->fetch();
            if (!$found) {
                $stmt = $pdo->prepare('INSERT INTO categories (name, type) VALUES (:n, "blog")');
                $stmt->execute([':n' => $new_cat]);
                $category_id = (int)$pdo->lastInsertId();
            } else {
                $category_id = (int)$found['id'];
            }
        }

        // Handle image upload
        if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../public/uploads/posts';
            if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0755, true); }
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
            $targetFilePath = $uploadDir . '/' . $fileName;
            
            // Basic validation for image type
            $imageFileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
            if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFilePath)) {
                    $image_path = '/uploads/posts/' . $fileName;
                }
            }
        }

        if ($title && $content) {
            try {
                $stmt = $pdo->prepare('INSERT INTO posts (title, content, category_id, image_path, status, created_by_admin_id, comment_closed) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$title, $content, $category_id, $image_path, $status, $admin['id'], $comment_closed]);
                header('Location: manage_posts.php?msg=Post+Added');
                exit;
            } catch (Exception $e) {
                $msg = 'Failed to save post: ' . $e->getMessage();
            }
        } else {
            $msg = 'Title and Content are required.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="admin-content">
    <div class="section-title"><h2>Add New <span style="color:var(--neon-glow)">Blog Post</span></h2></div>
    
    <div class="card" style="max-width: 800px; margin: 0 auto;">
        <?php if (isset($msg)): ?>
            <div class="admin-message error"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="admin-form-group">
                <label>Post Title</label>
                <input class="input" name="title" placeholder="Enter headline..." required>
            </div>
            
            <div class="admin-form-group">
                <label>Content (HTML allowed)</label>
                <textarea class="input" name="content" style="height: 300px;" placeholder="Write your post here..." required></textarea>
            </div>

            <div class="admin-form-group">
                <label>Category</label>
                <select name="category_id" class="input">
                    <option value="">-- No Category --</option>
                    <?php foreach(Category::all('blog') as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?> (<?= ucfirst($cat['type']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input class="input" name="new_category" placeholder="...or type a new category name to add it" style="margin-top:10px;" />
            </div>

            <div class="admin-form-group">
                <label>Featured Image (Optional)</label>
                <input type="file" name="image" accept="image/*" class="input" style="padding-top:10px;">
            </div>

            <div style="margin: 15px 0;">
                <label style="color: var(--error-red);">
                    <input type="checkbox" name="comment_closed"> 
                    Close Comments (Disable new submissions)
                </label>
            </div>

            <div style="margin: 15px 0;">
                <label><input type="checkbox" name="save_draft"> Save as Draft</label>
            </div>
            
            <button class="btn" style="width: 100%; border: 1px solid var(--accent); background: rgba(0, 242, 255, 0.05); color: var(--accent);">Publish Post</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>