<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'AI CareerPath';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | AI CareerPath</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/chat.css">
</head><body>
<div class="app-shell">
<?php if (logged_in()): ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="dashboard.php"><span class="brand-mark">✦</span><span>AI <b>CareerPath</b></span></a>
  <div class="nav-label">WORKSPACE</div>
  <nav>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>" href="dashboard.php">▦ <span>Dashboard</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='careers.php'?'active':'' ?>" href="careers.php">⌕ <span>Explore Careers</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='skills.php'?'active':'' ?>" href="skills.php">◈ <span>Skill Analysis</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='roadmap.php'?'active':'' ?>" href="roadmap.php">⌁ <span>Learning Roadmap</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='internships.php'?'active':'' ?>" href="internships.php">▤ <span>Internships</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='portfolio.php'?'active':'' ?>" href="portfolio.php">▣ <span>My Portfolio</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='profile.php'?'active':'' ?>" href="profile.php">◎ <span>My Profile</span></a>
    <a class="<?= basename($_SERVER['PHP_SELF'])==='assistant.php'?'active':'' ?>" href="assistant.php">✧ <span>AI Assistant</span></a>
  </nav>
  <div class="sidebar-bottom"><div class="mini-profile"><div class="avatar"><?= e(strtoupper(substr(current_user_name(),0,1))) ?></div><div><b><?= e(current_user_name()) ?></b><small>Student account</small></div></div><a class="logout" href="logout.php">↪ Sign out</a></div>
</aside>
<?php endif; ?>
<main class="main-area">
<?php if (logged_in()): ?><header class="topbar"><button class="menu-btn" id="menuBtn" aria-label="Toggle menu">☰</button><div class="crumb">Workspace <span>/</span> <?= e($pageTitle) ?></div><div class="top-actions"><span class="status-dot"></span><span class="top-greeting">Your career journey starts here</span><div class="avatar small"><?= e(strtoupper(substr(current_user_name(),0,1))) ?></div></div></header><?php endif; ?>
<div class="page-content">
