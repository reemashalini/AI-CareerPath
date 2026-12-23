<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_login();

$query = trim((string)($_GET['q'] ?? ''));
$mode = strtolower(trim((string)($_GET['mode'] ?? '')));
$modes = ['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Hybrid', 'remote' => 'Remote'];
if (!isset($modes[$mode])) $mode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_id'])) {
    $id = (int)$_POST['save_id'];
    $check = $pdo->prepare('SELECT id FROM saved_internships WHERE user_id=? AND internship_id=?');
    $check->execute([$_SESSION['user_id'], $id]);
    if ($check->fetch()) {
        $delete = $pdo->prepare('DELETE FROM saved_internships WHERE user_id=? AND internship_id=?');
        $delete->execute([$_SESSION['user_id'], $id]);
    } else {
        $insert = $pdo->prepare('INSERT IGNORE INTO saved_internships(user_id,internship_id) VALUES(?,?)');
        $insert->execute([$_SESSION['user_id'], $id]);
    }
    $redirectQuery = http_build_query(array_filter(['q' => $query, 'mode' => $mode]));
    redirect('internships.php' . ($redirectQuery ? '?' . $redirectQuery : ''));
}

$conditions = [];
$params = [$_SESSION['user_id']];
if ($query !== '') {
    $normalizedQuery = strtolower((string)preg_replace('/[^a-z0-9]+/i', '', $query));
    $terms = $normalizedQuery === 'uiux' ? ['ui/ux', 'ui ux', 'ui-ux'] : [$query];
    $searchParts = [];
    foreach ($terms as $term) {
        $like = '%' . $term . '%';
        foreach (['i.title', 'i.company', 'i.location', 'i.description'] as $column) {
            $searchParts[] = "$column LIKE ?";
            $params[] = $like;
        }
    }
    $conditions[] = '(' . implode(' OR ', $searchParts) . ')';
}
if ($mode !== '') {
    $conditions[] = 'LOWER(i.type)=?';
    $params[] = $mode;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("SELECT i.*, (s.id IS NOT NULL) AS saved FROM internships i LEFT JOIN saved_internships s ON s.internship_id=i.id AND s.user_id=? $where ORDER BY i.id DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Internships';
require 'includes/header.php';
?>
<section class="page-intro"><div class="eyebrow">TAKE THE NEXT STEP</div><h1>Find your opportunity</h1><p class="muted">Search sample internship listings by role or choose a work mode. These demo listings are not real job openings.</p></section>
<form class="search-form" method="get">
<input type="search" name="q" value="<?=e($query)?>" placeholder="Search role, company or skill (e.g. UI/UX)...">
<select name="mode" aria-label="Filter by work mode">
<option value="">All work modes</option>
<?php foreach ($modes as $value => $label): ?><option value="<?=e($value)?>" <?=$mode===$value?'selected':''?>><?=e($label)?></option><?php endforeach; ?>
</select>
<button class="btn primary" type="submit">Search</button>
<?php if ($query !== '' || $mode !== ''): ?><a class="btn outline" href="internships.php">Clear</a><?php endif; ?>
</form>
<p class="muted" style="margin:0 0 16px"><?=count($rows)?> demo listing(s) found<?= $mode ? ' · ' . e($modes[$mode]) : '' ?></p>
<div class="internship-grid">
<?php if (!$rows): ?>
<div class="empty-state" style="grid-column:1/-1"><div>▤</div><h3>No matching demo internships</h3><p class="muted">Try another keyword or work mode.</p></div>
<?php else: foreach ($rows as $internship): ?>
<article class="intern-card">
<div class="intern-card-top"><span class="company-mark">✦</span><span class="subtle-tag"><?=e($internship['type'])?></span></div>
<span class="priority medium">DEMO LISTING · NOT A REAL OPENING</span>
<h3><?=e($internship['title'])?></h3>
<p><?=e($internship['company'])?> · <?=e($internship['location'])?></p>
<div class="tag-list"><span><?=e($internship['duration'])?></span><span><?=e($internship['stipend'])?></span></div>
<p class="muted"><?=e($internship['description'])?></p>
<form method="post">
<input type="hidden" name="save_id" value="<?=$internship['id']?>">
<button class="btn <?=$internship['saved']?'secondary':'outline'?> full"><?= $internship['saved']?'♥ Saved · Remove':'♡ Save opportunity' ?></button>
</form>
</article>
<?php endforeach; endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
