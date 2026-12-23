<?php
require_once 'config/db.php'; require_once 'includes/functions.php'; require_login();
$q=trim($_GET['q']??''); $stmt=$pdo->prepare('SELECT * FROM careers WHERE title LIKE ? OR description LIKE ? ORDER BY id'); $like="%$q%"; $stmt->execute([$like,$like]); $careers=$stmt->fetchAll();
$pageTitle='Explore Careers'; require 'includes/header.php'; ?>
<section class="page-intro"><div class="eyebrow">FIND YOUR DIRECTION</div><h1>Explore career paths</h1><p class="muted">Discover roles where your interests, strengths and ambition can meet.</p></section>
<form class="search-form" method="get"><input name="q" value="<?=e($q)?>" placeholder="Search careers, skills or roles..."><button class="btn primary">Search</button></form>
<div class="career-grid"><?php foreach($careers as $c): ?><article class="career-card"><div class="career-card-top"><span class="career-symbol purple">✧</span><span class="subtle-tag"><?=e($c['category'])?></span></div><h3><?=e($c['title'])?></h3><p><?=e($c['description'])?></p><div class="tag-list"><?php foreach(explode(',',$c['skills']) as $s): ?><span><?=e(trim($s))?></span><?php endforeach; ?></div><div class="career-card-bottom"><span class="muted">Indicative range: <?=e($c['salary_range'])?></span><a href="career.php?id=<?=$c['id']?>">Explore role →</a></div></article><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
