<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/models/Category.php';
require_once __DIR__ . '/../app/models/Post.php';
require_admin();

$pdo = $GLOBALS['pdo'] ?? null;
$id = (int)($_GET['id'] ?? 0);
$post = Post::find($id);

if (!$post) { header('Location: manage_posts.php'); exit; }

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
        $image_path = $post['image_path']; // Keep existing image by default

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

        // Handle new image upload
        if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../public/uploads/posts';
            if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0755, true); }
            $fileName = uniqid('post_') . '_' . basename($_FILES['image']['name']);
            $targetFilePath = $uploadDir . '/' . $fileName;
            $imageFileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
            if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFilePath)) {
                    // Delete old image if it exists
                    if ($image_path && file_exists(__DIR__ . '/../public' . $image_path)) {
                        unlink(__DIR__ . '/../public' . $image_path);
                    }
                    $image_path = '/uploads/posts/' . $fileName;
                }
            }
        }

        if ($title && $content) {
            try {
                $stmt = $pdo->prepare('UPDATE posts SET title = ?, content = ?, category_id = ?, image_path = ?, status = ?, comment_closed = ? WHERE id = ?');
                $stmt->execute([$title, $content, $category_id, $image_path, $status, $comment_closed, $id]);
                header('Location: manage_posts.php?msg=Updated');
                exit;
            } catch (Exception $e) {
                $msg = 'Failed to update post: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="admin-content">
    <div class="section-title"><h2>Edit Post: <span style="color:var(--accent)"><?= htmlspecialchars($post['title']) ?></span></h2></div>
    
    <div class="card" style="max-width: 800px; margin: 0 auto;">
        <?php if (isset($msg)): ?>
            <div class="admin-message <?= strpos($msg, 'Failed') !== false ? 'error' : 'success' ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="admin-form-group">
                <label>Post Title</label>
                <input class="input" name="title" value="<?= htmlspecialchars($post['title']) ?>" required>
            </div>
            
            <div class="admin-form-group">
                <label>Content</label>
                <textarea class="input" name="content" style="height: 300px;" required><?= htmlspecialchars($post['content']) ?></textarea>
            </div>

            <div class="admin-form-group">
                <label>Category</label>
                <select name="category_id" class="input">
                    <option value="">-- No Category --</option>
                    <?php foreach(Category::all('blog') as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $post['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input class="input" name="new_category" placeholder="...or type a new category name to add it" style="margin-top:10px;" />
            </div>

            <div class="admin-form-group">
                <label>Featured Image (Optional)</label>
                <?php if ($post['image_path']): ?>
                    <img src="<?= htmlspecialchars($post['image_path']) ?>" alt="Current Image" style="max-width: 200px; height: auto; margin-bottom: 10px; border-radius: 8px; display: block;">
                <?php endif; ?>
                <input type="file" name="image" accept="image/*" class="input" style="padding-top:10px;">
            </div>

            <div style="margin: 15px 0;">
                <label>
                    <input type="checkbox" name="save_draft" <?= $post['status'] === 'draft' ? 'checked' : '' ?>> 
                    Save as Draft
                </label>
            </div>

            <div style="margin: 15px 0;">
                <label style="color: var(--error-red);">
                    <input type="checkbox" name="comment_closed" <?= ($post['comment_closed'] ?? 0) ? 'checked' : '' ?>> 
                    Close Comments (Disable new submissions)
                </label>
            </div>
            
            <button class="btn" style="width: 100%;">Update Post</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>