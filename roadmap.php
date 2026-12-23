<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$profileStmt = $pdo->prepare('SELECT target_role FROM user_profiles WHERE user_id=?');
$profileStmt->execute([$uid]);
$targetRole = trim((string)($profileStmt->fetchColumn() ?: ''));

$career = null;
$careerId = (int)($_GET['career_id'] ?? 0);
if ($careerId > 0) {
    $careerStmt = $pdo->prepare('SELECT id,title,description,skills FROM careers WHERE id=?');
    $careerStmt->execute([$careerId]);
    $career = $careerStmt->fetch() ?: null;
} elseif ($targetRole !== '') {
    $careerStmt = $pdo->prepare('SELECT id,title,description,skills FROM careers WHERE LOWER(title)=LOWER(?) LIMIT 1');
    $careerStmt->execute([$targetRole]);
    $career = $careerStmt->fetch() ?: null;
}

$skillStmt = $pdo->prepare('SELECT skill_name,score FROM user_skills WHERE user_id=?');
$skillStmt->execute([$uid]);
$userSkills = $skillStmt->fetchAll();
$skillScores = [];
foreach ($userSkills as $skill) {
    $key = strtolower((string)preg_replace('/[^a-z0-9]+/i', '', $skill['skill_name']));
    $skillScores[$key] = (int)$skill['score'];
}

$roleTitle = $career['title'] ?? ($targetRole !== '' ? $targetRole : 'your chosen career');
$roleDescription = $career['description'] ?? 'Build the foundational knowledge, practical skills and work examples expected for this career.';
$requiredSkills = $career
    ? array_values(array_filter(array_map('trim', explode(',', $career['skills']))))
    : array_column($userSkills, 'skill_name');
$firstSkillGroup = array_slice($requiredSkills, 0, (int)ceil(count($requiredSkills) / 2));
$secondSkillGroup = array_slice($requiredSkills, count($firstSkillGroup));
$formatSkills = static function (array $skills): string {
    return $skills ? implode(', ', $skills) : 'the core skills you identify for your target role';
};
$items = [
    ['01', 'Understand the role and set your baseline', 'Weeks 1–2', 'Review what '.$roleTitle.' work involves. Use the role description to identify the tools, typical tasks and outcomes employers expect. Compare the required skills with your self-assessment and choose two gaps to work on first.', $requiredSkills],
    ['02', 'Build your foundations', 'Weeks 3–5', 'Study the fundamentals of '.$formatSkills($firstSkillGroup).'. Complete short exercises and write down what you can now do independently.', $firstSkillGroup],
    ['03', 'Practice the remaining role skills', 'Weeks 6–8', 'Develop '.$formatSkills($secondSkillGroup).'. Apply each skill in a small task, then review your work against a clear checklist or example from the field.', $secondSkillGroup],
    ['04', 'Complete a career-focused project', 'Weeks 9–12', 'Choose a realistic problem related to '.$roleTitle.' and create an end-to-end project that demonstrates '.$formatSkills($requiredSkills).'. Document your decisions, process and results.', $requiredSkills],
    ['05', 'Get feedback and strengthen your portfolio', 'Weeks 13–14', 'Ask a peer, mentor or community to review the project. Improve it based on specific feedback, then write a concise case study describing the problem, your contribution and the outcome.', []],
    ['06', 'Prepare for applications and interviews', 'Weeks 15–16', 'Update your resume for '.$roleTitle.'. Practice explaining your project and how you used its required skills. Research roles, tailor applications and track follow-ups.', $requiredSkills],
];

$pageTitle = 'Learning Roadmap';
require 'includes/header.php';
?>
<a class="back-link" href="<?= $career ? 'career.php?id=' . (int)$career['id'] : 'dashboard.php' ?>">← Back<?= $career ? ' to ' . e($roleTitle) : ' to dashboard' ?></a>
<section class="page-intro"><div class="eyebrow">YOUR PLAN, ONE STEP AT A TIME</div><h1><?=e($roleTitle)?> learning roadmap</h1><p class="muted"><?=e($roleDescription)?></p></section>
<?php if ($career): ?>
<div class="panel"><h3>Career skills to build</h3><p class="muted">Your self-assessment is shown where skill names match. Skills without a score have not been assessed in your profile.</p><div class="tag-list"><?php foreach ($requiredSkills as $skillName): ?><?php $key=strtolower((string)preg_replace('/[^a-z0-9]+/i','',$skillName)); ?><span><?=e($skillName)?> · <?=array_key_exists($key,$skillScores)?$skillScores[$key].'% assessed':'not assessed'?></span><?php endforeach; ?></div></div>
<?php elseif (!$userSkills): ?>
<div class="panel"><p class="muted">Add a target role and your current skills in <a class="text-link" href="profile.php">My Profile</a> to personalize this roadmap further.</p></div>
<?php endif; ?>
<div class="roadmap-wrap"><?php foreach ($items as $item): ?><article class="roadmap-item"><div class="roadmap-marker"><?=$item[0]?></div><div class="roadmap-content"><div class="roadmap-top"><span class="subtle-tag"><?=e($item[2])?></span></div><h3><?=e($item[1])?></h3><p class="muted"><?=e($item[3])?></p><?php if ($item[4]): ?><div class="tag-list"><?php foreach (array_unique($item[4]) as $skillName): ?><span><?=e($skillName)?></span><?php endforeach; ?></div><?php endif; ?></div></article><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
