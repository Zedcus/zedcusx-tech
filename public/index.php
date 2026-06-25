<?php
/**
 * Homepage - ZedcusX Tech
 * Dynamically reflects data from Courses, Resources, Tools, and Services.
 */
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../app/models/Course.php';
require __DIR__ . '/../app/models/Post.php';
require __DIR__ . '/../app/models/Resource.php';
require __DIR__ . '/../app/models/Service.php';
// Tools model removed
require_once __DIR__ . '/../app/helpers/security.php';

// Fetch latest content for homepage display
$courses = Course::all();
$resources = Resource::all();
// Tools removed

$latest_posts = Post::all(['status' => 'published', 'limit' => 2]); // FIXED: Now passes an array
$services = Service::all(); // FIXED: Now uses the Service model for consistency

// SEO Meta Data for Home
$page_title = "Home - Empowering Student Innovation";
$meta_description = "Unlock specialized courses, and expert technical services. ZedcusX Tech is designed to launch your technical career with curated resources.";
$meta_keywords = "ZedcusX Tech home, student developer platform, learn coding for free, student resources Tanzania, expert tech services";

include __DIR__ . '/includes/header.php';
?>

  <section class="hero">
    <div class="hero-content">
      <div class="badge neon-border hero-badge float-ui">Your Future Starts Here</div>
      <h1 class="lead animate-up">
        Build Skills. Access Resources.<br>
        <span class="highlight-cyan"><span class="glitch-content">EMPOWER YOUR FUTURE.</span></span>
      </h1>
      <p class="sub lead-desc animate-up delay-1">ZedcusX Tech is a platform providing free courses, academic resources and tech services to help learners succeed in colleges, prepare them for the digital future and deliver standard tech services to all people.</p>
      <div class="hero-ctas animate-up delay-2">
        <a href="/learning.php" class="btn btn-neon skew-cta pulse-btn">START LEARNING</a>
        <a href="/services.php" class="btn btn-cyan-outline skew-cta">BROWSE SERVICES</a>
      </div>
    </div>
  </section>

  <!-- Courses Section -->
  <section class="featured-courses mt-50 reveal-on-scroll">
      <div class="section-header"><h2>Featured Courses</h2></div>
      <div class="cards">
        <?php foreach(array_slice($courses, 0, 4) as $c): ?>
        <article class="card animate-up">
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
            <span class="muted muted-small">ZedcusX Tech</span>
            <div class="g-ytsubscribe" data-channelid="UC_x5XG1OV2P6uYZ5JHSF17Q" data-layout="default" data-count="default"></div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="view-more-container">
        <a href="/learning.php" class="btn btn-royal-outline">Browse All Courses →</a>
      </div>
  </section>

  <!-- Top Resources Section -->
  <section class="resources-highlight mt-50 reveal-on-scroll">
    <div class="section-header"><h3>Top <span class="neon-glow-text">Resources</span></h3></div>
    <div class="resource-grid">
      <?php foreach(array_slice($resources, 0, 4) as $r): ?>
      <div class="card resource-card-horizontal animate-up">
        <div class="resource-preview">
           <div class="placeholder-center"><i class="fas fa-file-pdf fa-3x"></i></div>
           <?php if (!empty($r['file_path']) && str_ends_with(strtolower($r['file_path']), '.pdf')): ?>
             <!-- TECHNOLOGY: Switched to native object rendering to avoid paid API costs -->
             <object data="<?= htmlspecialchars($r['file_path']) ?>#toolbar=0&navpanes=0&scrollbar=0&view=FitH" type="application/pdf" width="100%" height="100%">
             </object>
           <?php endif; ?>
        </div>
        <div class="resource-info">
            <h3><?= htmlspecialchars($r['title']) ?></h3>
            <p class="muted small-muted"><?= htmlspecialchars($r['description']) ?></p>
            <div class="actions-row">
                <a class="btn btn-royal-outline" href="<?= htmlspecialchars($r['file_path']) ?>" target="_blank">View</a>
                <a class="btn btn-royal-outline btn-download" href="<?= htmlspecialchars($r['file_path']) ?>" download>Download</a>
            </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="section-cta">
      <a href="/resources.php" class="btn btn-royal-outline">Browse All Resources →</a>
    </div>
  </section>

  <!-- Services Highlight Section -->
  <section class="services-highlight mt-80 reveal-on-scroll">
    <div class="section-header">
      <h2>Expert <span class="neon-glow-text">Services</span></h2>
      <p class="muted">Professional solutions for your technical challenges.</p>
    </div>
    <div class="static-grid-2x2">
      <?php foreach(array_slice($services, 0, 4) as $s): ?>
        <div class="card service-card">
          <div class="icon-box" aria-hidden="true"><i class="<?= htmlspecialchars($s['icon_class']) ?>"></i></div>
          <h3 class="service-title"><?= htmlspecialchars($s['name']) ?></h3>
          <p class="service-desc"><?= htmlspecialchars($s['description']) ?></p>
          <p class="service-price" style="color: var(--accent); font-size: 0.85rem; font-weight: 700; margin-bottom: 10px;">Starting at <?= number_format($s['price'], 0) ?> TZS</p>
          
          <?php if (!empty($s['subservices'])): ?>
              <ul class="subservices-list">
                  <?php 
                  $subs = explode(',', $s['subservices']);
                  foreach($subs as $sub): 
                  ?>
                      <li><?= htmlspecialchars(trim($sub)) ?></li>
                  <?php endforeach; ?>
              </ul>
          <?php endif; ?>

          <a href="/services.php" class="btn-neon-home card-service-cta">Request this service</a>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="section-cta">
      <a href="/services.php" class="btn btn-royal-outline">Explore Our Services →</a>
    </div>
  </section>

  <!-- Latest Blog Posts Section -->
  <section class="latest-blog-posts mt-80 reveal-on-scroll">
    <div class="section-header">
      <h2>Latest <span class="neon-glow-text">Insights</span></h2>
      <p class="muted">Stay updated with our latest articles and tech insights.</p>
    </div>
    <?php if (empty($latest_posts)): ?>
        <p class="muted text-center">No blog posts available yet. Stay tuned!</p>
    <?php else: ?>
        <div class="cards">
            <?php foreach($latest_posts as $p): ?>
                <article class="card" style="text-align: left; align-items: flex-start; padding: 25px;">
                    <?php if ($p['image_path']): ?>
                        <img src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" style="max-width: 100%; height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 15px;">
                    <?php endif; ?>
                    <h3 style="color: var(--accent); margin-bottom: 10px; font-size: 1.4rem;"><?= htmlspecialchars($p['title']) ?></h3>
                    <p class="muted" style="font-size: 0.9rem; line-height: 1.6;"><?= htmlspecialchars(substr(strip_tags($p['content']), 0, 120)) ?>...</p>
                    <div style="display: flex; gap: 12px; margin-top: 10px; font-size: 0.8rem;" class="muted">
                        <form method="post" action="single_post.php?id=<?= $p['id'] ?>" style="margin:0;">
                            <input type="hidden" name="action" value="like">
                            <button type="submit" style="background:none;border:none;color:inherit;cursor:pointer;padding:0;font:inherit;">
                                <i class="fas fa-thumbs-up" style="color: var(--accent);"></i> <?= (int)($p['likes'] ?? 0) ?>
                            </button>
                        </form>
                        <a href="single_post.php?id=<?= $p['id'] ?>#comments-section" style="color:inherit;"><i class="fas fa-comment" style="color: var(--accent);"></i> <?= (int)($p['comment_count'] ?? 0) ?></a>
                    </div>
                    <a href="single_post.php?id=<?= $p['id'] ?>" class="btn btn-cyan-outline" style="margin-top: 15px;">Read More</a>
                    <span class="muted" style="font-size: 0.75rem; margin-top: 10px;">Published: <?= date('M d, Y', strtotime($p['created_at'])) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="section-cta">
            <a href="/blog.php" class="btn btn-royal-outline">View All Blog Posts →</a>
        </div>
    <?php endif; ?>
  </section>
  <!-- Tools section removed -->

<?php include __DIR__ . '/includes/footer.php';
