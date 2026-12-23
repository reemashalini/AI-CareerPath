<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/ai.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

function analyze_resume_with_gemini(string $path, string $mime): array
{
    $apiKey = getenv('GEMINI_API_KEY');
    if (!$apiKey) return ['analysis' => '', 'error' => 'Gemini API key is missing. Add GEMINI_API_KEY to the project .env file.'];

    $parts = [];
    if ($mime === 'application/pdf') {
        $contents = file_get_contents($path);
        if ($contents === false) return ['analysis' => '', 'error' => 'Could not read the saved resume file.'];
        $parts[] = ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($contents)]];
        $parts[] = ['text' => 'Analyze this resume. Return concise sections: education, experience, projects, technical skills, strengths, gaps, and three targeted career recommendations. Do not invent anything.'];
    } elseif ($mime === 'text/plain') {
        $resumeText = file_get_contents($path);
        if ($resumeText === false || trim($resumeText) === '') return ['analysis' => '', 'error' => 'Could not read text from the saved resume.'];
        $parts[] = ['text' => "Analyze this resume text. Do not invent anything.\n\nRESUME:\n" . substr($resumeText, 0, 30000)];
    } elseif ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
        if (!class_exists('ZipArchive')) return ['analysis' => '', 'error' => 'DOCX analysis requires the PHP ZIP extension.'];
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) return ['analysis' => '', 'error' => 'Could not open the saved DOCX resume.'];
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) return ['analysis' => '', 'error' => 'Could not read text from the saved DOCX resume.'];
        $resumeText = html_entity_decode(trim(preg_replace('/<\/w:p>/i', "\n", strip_tags($xml))), ENT_QUOTES | ENT_XML1, 'UTF-8');
        if ($resumeText === '') return ['analysis' => '', 'error' => 'Could not extract readable text from this resume.'];
        $parts[] = ['text' => "Analyze this resume text. Do not invent anything.\n\nRESUME:\n" . substr($resumeText, 0, 30000)];
    } else {
        return ['analysis' => '', 'error' => 'This resume file format cannot be analyzed. Upload a PDF, DOCX or TXT file.'];
    }

    $model = getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite';
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($apiKey);
    $payload = ['contents' => [['role' => 'user', 'parts' => $parts]], 'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 1200]];
    $raw = false;
    $status = 0;
    $curlError = '';
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 45,
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if ($status !== 503 || $attempt === 1) break;
        usleep(700000);
    }

    if ($raw === false) return ['analysis' => '', 'error' => 'Could not connect to Gemini. Check your internet connection and try again. ' . $curlError];
    $result = json_decode($raw, true);
    $analysis = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if ($status >= 200 && $status < 300 && $analysis !== '') return ['analysis' => $analysis, 'error' => ''];

    $providerError = $result['error']['message'] ?? 'Gemini returned no analysis.';
    $providerError = str_replace($apiKey, '[redacted]', $providerError);
    if ($status === 503) return ['analysis' => '', 'error' => 'Gemini is temporarily busy (HTTP 503). Please retry in a minute.'];
    if ($status === 429) return ['analysis' => '', 'error' => 'Gemini rate limit or quota reached. Please try again later or check your API quota.'];
    return ['analysis' => '', 'error' => 'Gemini analysis failed (HTTP ' . $status . '): ' . $providerError];
}

$uid = (int)$_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['retry_resume_analysis'])) {
    $resumeStmt = $pdo->prepare('SELECT resume_path FROM user_profiles WHERE user_id=?');
    $resumeStmt->execute([$uid]);
    $savedPath = (string)($resumeStmt->fetchColumn() ?: '');
    $filename = basename($savedPath);
    $resumeFilePath = __DIR__ . '/uploads/resumes/' . $filename;
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $mimeByExtension = [
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    if ($savedPath === '' || strpos($filename, $uid . '-') !== 0 || !is_file($resumeFilePath)) {
        $error = 'The saved resume file could not be found. Upload it again to continue.';
    } elseif (!isset($mimeByExtension[$extension])) {
        $error = 'The saved resume format cannot be analyzed. Upload a PDF, DOCX or TXT file.';
    } else {
        $result = analyze_resume_with_gemini($resumeFilePath, $mimeByExtension[$extension]);
        if ($result['error'] !== '') {
            $error = $result['error'];
        } else {
            $update = $pdo->prepare('UPDATE user_profiles SET resume_analysis=? WHERE user_id=?');
            $update->execute([$result['analysis'], $uid]);
            $success = 'Resume analyzed successfully.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $headline = trim((string)($_POST['headline'] ?? ''));
    $education = trim((string)($_POST['education'] ?? ''));
    $targetRole = trim((string)($_POST['target_role'] ?? ''));
    $skills = trim((string)($_POST['skills'] ?? ''));
    $interests = trim((string)($_POST['interests'] ?? ''));

    $profileStmt = $pdo->prepare('INSERT INTO user_profiles(user_id,headline,education,target_role,skills,interests) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE headline=VALUES(headline), education=VALUES(education), target_role=VALUES(target_role), skills=VALUES(skills), interests=VALUES(interests)');
    $profileStmt->execute([$uid, $headline, $education, $targetRole, $skills, $interests]);

    $pdo->prepare('DELETE FROM user_skills WHERE user_id=?')->execute([$uid]);
    $insertSkill = $pdo->prepare('INSERT INTO user_skills(user_id,skill_name,score) VALUES(?,?,?)');
    foreach (array_filter(array_map('trim', explode(',', $skills))) as $index => $skill) {
        $score = max(0, min(100, (int)($_POST['skill_score'][$index] ?? 50)));
        $insertSkill->execute([$uid, substr($skill, 0, 120), $score]);
    }

    $resumeFile = $_FILES['resume'] ?? null;
    if ($resumeFile && $resumeFile['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($resumeFile['error'] !== UPLOAD_ERR_OK) {
            $error = $resumeFile['error'] === UPLOAD_ERR_INI_SIZE || $resumeFile['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'Resume upload exceeds the server upload size limit.'
                : 'Resume upload failed. Try again with a PDF or TXT file.';
        } else {
            $file = $resumeFile;
            $allowed = [
                'application/pdf' => 'pdf',
                'text/plain' => 'txt',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            ];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']) ?: '';
            finfo_close($finfo);
            if (!isset($allowed[$mime])) {
                $error = 'Upload a PDF, DOCX or TXT resume.';
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $error = 'Resume must be 10 MB or smaller.';
            } elseif ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' && !class_exists('ZipArchive')) {
                $error = 'DOCX analysis requires the PHP ZIP extension. Upload a PDF or TXT resume instead.';
            } else {
                $directory = __DIR__ . '/uploads/resumes';
                if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
                    $error = 'Could not create the resume upload directory.';
                } else {
                    $filename = $uid . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                    $destination = $directory . '/' . $filename;
                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        $error = 'Could not save the resume.';
                    } else {
                        $result = analyze_resume_with_gemini($destination, $mime);
                        $update = $pdo->prepare('UPDATE user_profiles SET resume_path=?, resume_filename=?, resume_analysis=? WHERE user_id=?');
                        $update->execute(['uploads/resumes/' . $filename, basename($file['name']), $result['analysis'], $uid]);
                        if ($result['error'] !== '') {
                            $error = 'Resume uploaded, but analysis did not complete. ' . $result['error'];
                        } else {
                            $success = 'Resume uploaded and analyzed successfully.';
                        }
                    }
                }
            }
        }
    } elseif ($error === '') {
        $success = 'Profile saved.';
    }
}

$stmt = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id=?');
$stmt->execute([$uid]);
$profile = $stmt->fetch() ?: [];
$skillStmt = $pdo->prepare('SELECT skill_name, score FROM user_skills WHERE user_id=? ORDER BY id');
$skillStmt->execute([$uid]);
$profileSkills = $skillStmt->fetchAll();

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="eyebrow">YOUR CAREER PROFILE</div><h1>Profile and resume</h1><p class="muted">Add real information so recommendations and the AI assistant reflect you.</p></section>
<div class="content-grid portfolio-layout">
<section class="panel">
<?php if ($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?>
<?php if ($success): ?><div class="alert" style="background:#17372e;border-color:#2f765a;color:#82dfb3"><?=e($success)?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<label>Professional headline</label><input name="headline" value="<?=e($profile['headline']??'')?>" placeholder="Example: Final-year Computer Science student">
<label>Education</label><input name="education" value="<?=e($profile['education']??'')?>" placeholder="Degree, institution and year">
<label>Target role</label><input name="target_role" value="<?=e($profile['target_role']??'')?>" placeholder="Example: Full-Stack Developer">
<label>Skills (comma-separated)</label><input name="skills" value="<?=e($profile['skills']??implode(', ', array_column($profileSkills,'skill_name')))?>" placeholder="JavaScript, SQL, Communication">
<label>Skills already assessed (one score per skill, 0–100)</label>
<div class="tag-list"><?php foreach($profileSkills as $i=>$skill): ?><span><?=e($skill['skill_name'])?> <input name="skill_score[]" type="number" min="0" max="100" value="<?=$skill['score']?>" style="display:inline;width:60px;padding:5px"></span><?php endforeach; ?></div>
<label>Interests</label><textarea name="interests" rows="3" placeholder="Areas, industries or problems you enjoy"><?=e($profile['interests']??'')?></textarea>
<label>Resume (PDF, DOCX or TXT, max 10 MB)</label><input type="file" name="resume" accept=".pdf,.docx,.txt">
<button class="btn primary full">Save profile and resume +</button>
</form>
</section>
<section class="panel">
<h3>Resume analysis</h3>
<?php if (!empty($profile['resume_filename'])): ?>
<p class="muted">Saved: <?=e($profile['resume_filename'])?></p>
<?php if (!empty($profile['resume_analysis'])): ?>
<div class="muted" style="white-space:pre-wrap"><?=e($profile['resume_analysis'])?></div>
<?php else: ?>
<p class="muted">The resume is saved, but Gemini analysis is not available yet. You can retry without uploading the file again.</p>
<form method="post"><input type="hidden" name="retry_resume_analysis" value="1"><button class="btn secondary full">Retry resume analysis</button></form>
<?php endif; ?>
<?php else: ?>
<div class="empty-state"><div>▣</div><h3>No resume analysis yet</h3><p class="muted">Upload a resume and configure Gemini to receive a profile-based review.</p></div>
<?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
