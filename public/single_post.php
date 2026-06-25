<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../app/models/Post.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$id = (int)($_GET['id'] ?? 0);

// 1. Handle Background/AJAX Logic BEFORE any HTML output (header)
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'load_more_comments') {
        $offset = (int)($_GET['offset'] ?? 0);
        $more_comments = Post::getApprovedComments($id, 10, $offset);
        header('Content-Type: application/json');
        echo json_encode($more_comments);
        exit;
    }
    
    if ($_GET['action'] === 'submit_comment_ajax') {
        header('Content-Type: application/json');
        
        // HONEYPOT: If this field is filled, it's a bot
        if (!empty($_POST['website_url'])) { echo json_encode(['success' => false, 'error' => 'Spam detected.']); exit; }
        
        // RATE LIMIT: 60 seconds between comments
        $now = time();
        if (isset($_SESSION['last_comment_time']) && ($now - $_SESSION['last_comment_time']) < 60) {
            echo json_encode(['success' => false, 'error' => 'Please wait 60 seconds between comments.']); exit;
        }

        $name = trim($_POST['name'] ?? '');
        $comment = htmlspecialchars(strip_tags(trim($_POST['comment'] ?? '')), ENT_QUOTES, 'UTF-8');

        if (strlen($name) >= 2 && strlen($comment) >= 3 && $id) {
            $success = Post::addComment(['post_id' => $id, 'name' => $name, 'comment' => $comment]);
            $_SESSION['last_comment_time'] = time();
            echo json_encode(['success' => true, 'message' => 'Thank you! Your comment is awaiting moderation.']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Fields missing.']);
        }
        exit;
    }
}

$post = Post::find($id);

if (!$post || ($post['status'] !== 'published' && !isset($_SESSION['admin']))) {
    // Redirect to blog list if post not found or not published
    header('Location: blog.php');
    exit;
}

// 2. Handle standard Like button logic (Updates DB and re-fetches post data)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'like') {
        if (!isset($_SESSION['liked_posts'])) $_SESSION['liked_posts'] = [];
        
        if (!in_array($id, $_SESSION['liked_posts'])) {
            if (Post::incrementLikes($id)) {
                $_SESSION['liked_posts'][] = $id;
                $post = Post::find($id);
            }
        }
    }
}

// 3. Include Header only after all possible redirects or exit points
include __DIR__ . '/includes/header.php';

// Fetch initial 5 approved comments
$comments = Post::getApprovedComments($id, 5, 0);

// SEO Meta Data for Single Post
$page_title = htmlspecialchars($post['title']);
$meta_description = htmlspecialchars(substr(strip_tags($post['content']), 0, 160)) . "...";
$meta_keywords = "ZedcusX Tech, " . htmlspecialchars($post['category_name'] ?? 'Tech') . ", " . htmlspecialchars($post['title']);
?>

<div class="container" style="max-width: 900px; margin: 0 auto;">
    <article class="card post-article">
        <span class="badge" style="margin-bottom: 15px;">
            <?= date('M d, Y', strtotime($post['created_at'])) ?>
        </span>
        <h1 class="post-title">
            <?= htmlspecialchars($post['title']) ?>
        </h1>
        <?php if ($post['image_path']): ?>
            <img src="<?= htmlspecialchars($post['image_path']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" class="post-article-image">
        <?php endif; ?>
        <div class="post-content muted">
            <?= nl2br(htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8')) ?>
        </div>
        <div class="post-footer">
            <div class="post-meta-info">
                <form method="post" style="margin: 0;">
                    <input type="hidden" name="action" value="like">
                    <?php $has_liked = isset($_SESSION['liked_posts']) && in_array($id, $_SESSION['liked_posts']); ?>
                    <button type="submit" class="btn btn-neon-home" <?= $has_liked ? 'disabled' : '' ?>>
                        <i class="fas fa-thumbs-up"></i> <?= (int)($post['likes'] ?? 0) ?>
                    </button>
                </form>
                <span class="muted">
                    <i class="fas fa-comment"></i> <?= (int)($post['comment_count'] ?? 0) ?>
                </span>
            </div>

            <span class="tech-muted">By ZedcusX</span>
        </div>

        <div class="post-meta-info" style="margin-top: 30px; font-size: 0.9rem;">
            <a href="javascript:void(0)" onclick="document.getElementById('comments-section').scrollIntoView({behavior:'smooth'})" class="post-comments-link">
                <i class="fas fa-comments" style="color: var(--accent);"></i> View Comments
            </a>
        </div>

        <!-- Comments Section -->
        <div id="comments-section" style="margin-top: 50px; width: 100%;"> <!-- Keep width 100% for now -->
            <h3 class="comments-section-header">💬 Comments</h3>
            <div id="ajax-msg" class="ajax-message"></div>
            
            <div id="comment-list">
                <?php foreach($comments as $c): ?>
                    <div class="comment-item">
                        <div class="comment-item-header">
                            <strong><?= htmlspecialchars($c['name']) ?></strong>
                            <small class="muted"><?= date('M d, Y', strtotime($c['created_at'])) ?></small>
                        </div>
                        <p class="muted comment-item-body"><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="comment-actions">
                <div id="load-more-container" style="<?= (int)($post['comment_count'] ?? 0) <= 5 ? 'display:none;' : '' ?>">
                    <button onclick="loadMoreComments()" class="btn btn-royal-outline">View More</button>
                </div>
                
                <?php if (!($post['comment_closed'] ?? 0)): ?>
                    <button onclick="toggleCommentForm()" class="btn btn-cyan-outline">Add Comment</button>
                <?php endif; ?>
            </div>

            <?php if ($post['comment_closed'] ?? 0): ?>
                <p class="muted comment-closed-message">
                    The conversation for this post has been closed by ZedcusX.
                </p>
            <?php else: ?>
            <!-- Comment Form -->
            <div id="add-comment" class="card comment-form-container"> <!-- card class is already present -->
                <h4>Leave a Comment</h4>
                <form id="ajax-comment-form" onsubmit="submitComment(event)">
                    <input type="hidden" name="action" value="comment">
                    <input type="text" name="website_url" class="comment-form-honeypot" style="display:none" tabindex="-1" autocomplete="off">

                    <div class="comment-form-group-row">
                        <div class="form-group">
                            <label>Name</label>
                            <input class="input" name="name" required placeholder="Your name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Comment</label>
                        <textarea class="input comment-form-textarea" name="comment" required placeholder="What are your thoughts?"></textarea>
                    </div>
                    <button class="btn btn-neon btn-full">Post Comment</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="post-footer" style="margin-top: 40px; text-align: center; padding-top: 30px; justify-content: center;">
            <a href="blog.php" class="btn btn-royal-outline btn-full">← Back to Blog Archives</a>
        </div>
    </article>
</div>

<script>
let currentOffset = 5;
const postId = <?= $id ?>;
const totalComments = <?= (int)($post['comment_count'] ?? 0) ?>;

function toggleCommentForm() {
    const form = document.getElementById('add-comment');
    form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'flex' : 'none';
    if (form.style.display === 'flex') form.scrollIntoView({ behavior: 'smooth' });
}

async function submitComment(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const msgDiv = document.getElementById('ajax-msg');

    try {
        const response = await fetch(`single_post.php?id=${postId}&action=submit_comment_ajax`, {
            method: 'POST',
            body: formData
        });
        
        let result;
        try {
            result = await response.json();
        } catch(e) {
            throw new Error('Invalid server response');
        }
        
        if (result.success) {
            toggleCommentForm(); // Close form
            form.reset();
            // Refresh load time for next submission
            <?php $_SESSION['form_load_time'] = time(); ?>
            msgDiv.style.color = 'var(--accent)';
            msgDiv.textContent = result.message;
            msgDiv.style.display = 'block';
            msgDiv.scrollIntoView({ behavior: 'smooth' });
        } else {
            msgDiv.style.color = 'var(--error-red)';
            msgDiv.textContent = result.error || 'Submission failed.';
            msgDiv.style.display = 'block';
        }
    } catch (err) { 
        msgDiv.style.color = 'var(--error-red)';
        msgDiv.textContent = 'A connection error occurred. Please try again.';
        msgDiv.style.display = 'block';
    }
}

async function loadMoreComments() {
    try {
        const response = await fetch(`single_post.php?id=${postId}&action=load_more_comments&offset=${currentOffset}`);
        const comments = await response.json();
        const list = document.getElementById('comment-list');

        comments.forEach(c => {
            const div = document.createElement('div');
            div.className = 'comment-item';
            
            // Use DOM methods to prevent XSS
            const header = document.createElement('div');
            header.className = 'comment-item-header';
            
            const name = document.createElement('strong');
            name.textContent = c.name;
            
            const date = document.createElement('small');
            date.className = 'muted';
            date.textContent = new Date(c.created_at).toLocaleDateString('en-US', {month:'short', day:'numeric', year:'numeric'});
            
            const commentBody = document.createElement('p');
            commentBody.className = 'muted comment-item-body';
            commentBody.textContent = c.comment;
            
            header.appendChild(name);
            header.appendChild(date);
            div.appendChild(header);
            div.appendChild(commentBody);
            list.appendChild(div);
        });

        currentOffset += 10;
        if (currentOffset >= totalComments) document.getElementById('load-more-container').style.display = 'none';
    } catch (err) { alert('Could not load more comments.'); }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>