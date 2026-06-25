<?php
/**
 * Blog Listing - ZedcusX Tech
 * Handles searching and category filtering for articles.
 */
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../app/models/Post.php';
require __DIR__ . '/../app/models/Category.php';
require_once __DIR__ . '/../app/helpers/security.php';

// 1. Capture and sanitize filters
$q = trim($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$month = (int)($_GET['month'] ?? 0);
$year = (int)($_GET['year'] ?? 0);

// 2. Prepare filter array for the model
$params = ['status' => 'published'];
if ($q)        $params['q'] = $q;
if ($category) $params['category'] = $category;
if ($month)    $params['month'] = $month;
if ($year)     $params['year'] = $year;

// 3. Fetch data
$posts = Post::all($params);
$categories = Category::getCategoriesWithPosts();
$archives = Post::getArchives();

$page_title = "Blog - Tech Insights & Insights";
include __DIR__ . '/includes/header.php';
?>

<section class="blog-hero">
    <div class="container">
        <div class="section-header">
            <h1 class="lead animate-up">
                <span class="glitch-content" style="color: #fff;">Tech Archives</span>
            </h1>
            <p class="muted animate-up delay-1">Explore our latest thoughts, tutorials, and digital innovations.</p>
        </div>

        <div class="search-wrapper animate-up delay-2">
            <form action="blog.php" method="GET" class="search-box">
                <input type="text" name="q" class="input" placeholder="Search articles..." value="<?= htmlspecialchars($q) ?>">
                <button type="submit" class="btn btn-neon">SEARCH</button>
            </form>
        </div>
    </div>
</section>

<div class="container mt-50 mb-80">
    <div class="blog-main-content-grid">
        <!-- Sidebar on the Left -->
        <aside class="blog-sidebar reveal-on-scroll">
            <div class="card" style="text-align: left; align-items: stretch; margin-bottom: 20px;">
                <h4 style="border-bottom: 1px solid var(--border); padding-bottom: 10px; margin-bottom: 15px;">Categories</h4>
                <ul style="list-style: none; display: flex; flex-direction: column; gap: 8px;">
                    <li><a href="blog.php" class="<?= !$category ? 'highlight-cyan' : 'muted' ?>">All Topics</a></li>
                    <?php foreach($categories as $cat): ?>
                        <li>
                            <a href="blog.php?category=<?= $cat['id'] ?>" class="<?= $category == $cat['id'] ? 'highlight-cyan' : 'muted' ?>">
                                <?= htmlspecialchars($cat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="card" style="text-align: left; align-items: stretch;">
                <h4 style="border-bottom: 1px solid var(--border); padding-bottom: 10px; margin-bottom: 15px;">Post Archives</h4>
                <ul style="list-style: none; display: flex; flex-direction: column; gap: 8px;">
                    <li><a href="blog.php" class="<?= !$year ? 'highlight-cyan' : 'muted' ?>">Most Recent</a></li>
                    <?php foreach($archives as $arch): ?>
                        <li>
                            <a href="blog.php?month=<?= $arch['month'] ?>&year=<?= $arch['year'] ?>" 
                               class="<?= ($month == $arch['month'] && $year == $arch['year']) ? 'highlight-cyan' : 'muted' ?>">
                                <?= htmlspecialchars($arch['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>

        <!-- Main Blog Content -->
        <main class="blog-posts-area">
            <?php if (empty($posts)): ?>
                <div class="reveal-on-scroll text-center" style="padding: 60px 0;">
                    <i class="fas fa-search-minus fa-3x muted" style="margin-bottom: 20px; opacity: 0.3;"></i>
                    <h2 class="muted">No results found</h2>
                    <p class="muted">We couldn't find any posts matching your criteria.</p>
                    <a href="blog.php" class="btn btn-cyan-outline mt-20">Clear All Filters</a>
                </div>
            <?php else: ?>
                <div class="cards reveal-on-scroll" style="grid-template-columns: 1fr;">
                    <?php foreach($posts as $p): ?>
                        <article class="card animate-up" style="text-align: left; align-items: flex-start; padding: 25px;">
                            <?php if (!empty($p['image_path'])): ?>
                                <img src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" 
                                     style="width: 100%; height: 300px; object-fit: cover; border-radius: 8px; margin-bottom: 20px; border: 1px solid var(--border);">
                            <?php endif; ?>
                            
                            <div class="post-meta">
                                <span class="badge"><?= date('M d, Y', strtotime($p['created_at'])) ?></span>
                                <?php if(!empty($p['category_name'])): ?>
                                    <span class="tech-muted" style="font-size: 0.8rem;">#<?= htmlspecialchars($p['category_name']) ?></span>
                                <?php endif; ?>
                            </div>

                            <h3 style="color: var(--accent); margin: 15px 0; font-size: 1.8rem; font-family: 'Orbitron', sans-serif;">
                                <?= htmlspecialchars($p['title']) ?>
                            </h3>
                            
                            <p class="muted" style="font-size: 1rem; line-height: 1.7;">
                                <?= htmlspecialchars(substr(strip_tags($p['content']), 0, 250)) ?>...
                            </p>

                            <div style="display: flex; gap: 20px; margin-top: 15px; font-size: 0.85rem;" class="muted">
                                <span><i class="fas fa-thumbs-up" style="color: var(--accent);"></i> <?= (int)($p['likes'] ?? 0) ?></span>
                                <span><i class="fas fa-comment" style="color: var(--accent);"></i> <?= (int)($p['comment_count'] ?? 0) ?></span>
                            </div>

                            <a href="single_post.php?id=<?= $p['id'] ?>" class="btn btn-cyan-outline skew-cta" style="margin-top: 25px;">READ FULL ARTICLE</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>