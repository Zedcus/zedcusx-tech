<?php
// SECURITY: Disable display_errors in production to prevent information leakage
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- Primary SEO Metadata -->
  <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . " | ZedcusX Tech" : "ZedcusX Tech - Empowering Student Tech Excellence"; ?></title>
  <meta name="description" content="<?php echo isset($meta_description) ? htmlspecialchars($meta_description) : "ZedcusX Tech is the ultimate hub for students to learn coding, access academic resources, and use professional developer tools for free."; ?>">
  <meta name="keywords" content="<?php echo isset($meta_keywords) ? htmlspecialchars($meta_keywords) : "student tech, coding courses, academic resources, developer tools, ZedcusX, free education, tech services"; ?>">
  <meta name="author" content="ZedcusX Tech Team">
  <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">

  <!-- Open Graph / Social Media -->
  <meta property="og:site_name" content="ZedcusX Tech">
  <meta property="og:title" content="<?php echo isset($page_title) ? htmlspecialchars($page_title) : "ZedcusX Tech"; ?>">
  <meta property="og:description" content="Empowering the next generation of creators with free tech education and tools.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">

  <link rel="stylesheet" href="/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <script defer src="/js/main.js"></script>
  <script src="https://apis.google.com/js/platform.js"></script>
</head>
<body>
  <?php
  // record a visit for analytics
  if (file_exists(__DIR__ . '/../../app/helpers/analytics.php')) {
      require_once __DIR__ . '/../../app/helpers/analytics.php';
      record_visit($_SERVER['REQUEST_URI'] ?? '/');
  }
  ?>

  <header class="site-header">
    <div class="container navbar">
      <div class="brand">
        <a href="/" class="neon-glow-text">Zedcus<span class="neon-glow-text">X</span> <span class="tech-muted">Tech</span></a>
      </div>
      <button class="menu-toggle" id="mobile-menu-btn" aria-label="Toggle navigation">
        <span></span>
        <span></span>
        <span></span>
      </button>
      <nav class="nav-links" aria-label="Main navigation">
        <a href="/" class="nav-item">Home</a>
        <a href="/learning.php" class="nav-item">Courses</a>
        <a href="/resources.php" class="nav-item">Resources</a>
        <a href="/services.php" class="nav-item">Services</a>
        <a href="/blog.php" class="nav-item">Blog</a>
      </nav>
    </div>
  </header>
  <main class="container">
