<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT skill_name, score FROM user_skills WHERE user_id=?');
$stmt->execute([$uid]);
$skills = $stmt->fetchAll();

$profileStmt = $pdo->prepare('SELECT target_role FROM user_profiles WHERE user_id=?');
$profileStmt->execute([$uid]);
$targetRole = trim((string)($profileStmt->fetchColumn() ?: ''));
$careerId = (int)($_GET['career_id'] ?? 0);

$normalize = static function (string $value): string {
    return strtolower((string)preg_replace('/[^a-z0-9]+/i', '', $value));
};
$scoreBySkill = [];
foreach ($skills as $skill) {
    $scoreBySkill[$normalize($skill['skill_name'])] = (int)$skill['score'];
}

$matchedCareer = null;
$careerStmt = $pdo->prepare('SELECT id,title,skills FROM careers WHERE id=?');
if ($careerId > 0) {
    $careerStmt->execute([$careerId]);
    $matchedCareer = $careerStmt->fetch() ?: null;
}
if (!$matchedCareer && $targetRole !== '') {
    $careers = $pdo->query('SELECT id, title, skills FROM careers')->fetchAll();
    $normalizedTarget = $normalize($targetRole);
    foreach ($careers as $career) {
        if ($normalize($career['title']) === $normalizedTarget) {
            $matchedCareer = $career;
            break;
        }
    }
    if (!$matchedCareer && strlen($normalizedTarget) >= 4) {
        foreach ($careers as $career) {
            $normalizedTitle = $normalize($career['title']);
            if (strpos($normalizedTitle, $normalizedTarget) !== false || strpos($normalizedTarget, $normalizedTitle) !== false) {
                $matchedCareer = $career;
                break;
            }
        }
    }
}

$priorities = [];
if ($matchedCareer) {
    foreach (array_filter(array_map('trim', explode(',', $matchedCareer['skills']))) as $requiredSkill) {
        $key = $normalize($requiredSkill);
        $priorities[$key] = [
            'name' => $requiredSkill,
            'score' => array_key_exists($key, $scoreBySkill) ? $scoreBySkill[$key] : null,
        ];
    }
} else {
    foreach ($skills as $skill) {
        $priorities[$normalize($skill['skill_name'])] = [
            'name' => $skill['skill_name'],
            'score' => (int)$skill['score'],
        ];
    }
}

$priorities = array_values($priorities);
usort($priorities, static function (array $a, array $b): int {
    if ($a['score'] === null) return $b['score'] === null ? 0 : -1;
    if ($b['score'] === null) return 1;
    return $a['score'] <=> $b['score'];
});
$priorities = array_slice($priorities, 0, 3);

$pageTitle = 'Skill Analysis';
require 'includes/header.php';
?>
<a class="back-link" href="<?= $matchedCareer ? 'career.php?id=' . (int)$matchedCareer['id'] : 'dashboard.php' ?>">← Back<?= $matchedCareer ? ' to ' . e($matchedCareer['title']) : ' to dashboard' ?></a>
<section class="page-intro"><div class="eyebrow">KNOW YOUR STRENGTHS</div><h1>Skill gap analysis</h1><p class="muted">Your scores come from the skill profile you maintain in My Profile.</p></section>
<div class="content-grid">
<section class="panel">
<div class="panel-head"><div><h3>Your current skill profile</h3><p class="muted">Personal self-assessment scores</p></div><span class="subtle-tag"><?=count($skills)?> SKILLS</span></div>
<?php if (!$skills): ?>
<div class="empty-state"><div>◈</div><h3>No skills assessed yet</h3><p class="muted">Add your skills and confidence scores in My Profile.</p></div>
<?php else: foreach ($skills as $skill): ?>
<div class="skill-row"><div class="skill-label"><b><?=e($skill['skill_name'])?></b><span><?=$skill['score']?>%</span></div><div class="progress-track"><div class="progress-fill" style="width:<?=$skill['score']?>%"></div></div></div>
<?php endforeach; endif; ?>
</section>
<section class="panel insight-panel"><div class="insight-icon">✧</div><div class="eyebrow">YOUR NEXT FOCUS</div>
<?php if ($priorities): ?>
<h3><?=e($priorities[0]['name'])?></h3>
<p class="muted"><?php if ($priorities[0]['score'] === null): ?>This is listed as a skill for <?=e($matchedCareer['title'])?>, but you have not added it to your assessed skills yet.<?php else: ?>Your self-rating is <?=$priorities[0]['score']?>%. Focused practice and a project can help build confidence in this area.<?php endif; ?></p>
<?php else: ?>
<h3>Add your skills to get started</h3><p class="muted">Enter a target role and assess your skills in My Profile to see personalized priorities.</p>
<?php endif; ?>
<a class="btn primary full" href="profile.php">Update my profile →</a>
</section>
</div>
<section class="panel">
<div class="panel-head"><div><h3>Suggested skill priorities</h3><p class="muted"><?php if ($matchedCareer): ?>Based on <?=e($matchedCareer['title'])?> requirements and your skill scores.<?php elseif ($targetRole !== ''): ?>Ranked from your skill scores. We could not match “<?=e($targetRole)?>” to a career path in the catalog.<?php else: ?>Ranked from your current self-assessment scores. Add a target role to include role requirements.<?php endif; ?></p></div></div>
<?php if (!$priorities): ?>
<div class="empty-state"><div>◈</div><h3>No priorities to show yet</h3><p class="muted">Add skills and scores in My Profile to get recommendations based on your data.</p><a class="btn primary" href="profile.php">Go to My Profile →</a></div>
<?php else: ?>
<div class="priority-grid">
<?php foreach ($priorities as $priority): ?>
<?php
if ($priority['score'] === null) {
    $priorityLabel = 'NOT ASSESSED';
    $priorityClass = 'high';
    $priorityDescription = 'Required for ' . $matchedCareer['title'] . '. Add this skill to My Profile and assess your current level.';
} elseif ($priority['score'] < 40) {
    $priorityLabel = 'HIGH PRIORITY · ' . $priority['score'] . '%';
    $priorityClass = 'high';
    $priorityDescription = 'Your self-rating is low. Practice the basics and build a small project using this skill.';
} elseif ($priority['score'] < 70) {
    $priorityLabel = 'MEDIUM PRIORITY · ' . $priority['score'] . '%';
    $priorityClass = 'medium';
    $priorityDescription = 'Strengthen this skill with focused practice and apply it in a portfolio project.';
} else {
    $priorityLabel = 'KEEP BUILDING · ' . $priority['score'] . '%';
    $priorityClass = 'low';
    $priorityDescription = 'This is one of your stronger skills. Keep developing it through practical work.';
}
?>
<div><span class="priority <?=$priorityClass?>"><?=e($priorityLabel)?></span><b><?=e($priority['name'])?></b><small><?=e($priorityDescription)?></small></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
