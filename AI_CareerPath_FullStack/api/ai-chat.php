<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

header('Content-Type: application/json');
$body = json_decode(file_get_contents('php://input') ?: '{}', true);
$message = trim((string)($body['message'] ?? ''));
if ($message === '' || mb_strlen($message) > 4000) {
    http_response_code(400);
    echo json_encode(['error' => 'Enter a career question between 1 and 4000 characters.']);
    exit;
}

$uid = (int)$_SESSION['user_id'];
$profile = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id=?');
$profile->execute([$uid]);
$profileRow = $profile->fetch();
$projects = $pdo->prepare('SELECT title, description, project_link FROM projects WHERE user_id=? ORDER BY created_at DESC LIMIT 10');
$projects->execute([$uid]);
$projectRows = $projects->fetchAll();
$skills = $pdo->prepare('SELECT skill_name, score FROM user_skills WHERE user_id=? ORDER BY score DESC');
$skills->execute([$uid]);
$skillRows = $skills->fetchAll();

$context = [
    'student_name' => current_user_name(),
    'headline' => $profileRow['headline'] ?? null,
    'education' => $profileRow['education'] ?? null,
    'target_role' => $profileRow['target_role'] ?? null,
    'interests' => $profileRow['interests'] ?? null,
    'resume_analysis' => $profileRow['resume_analysis'] ?? null,
    'skills' => $skillRows,
    'projects' => $projectRows,
];
$history = $pdo->prepare('SELECT role, message FROM ai_chat_messages WHERE user_id=? ORDER BY id DESC LIMIT 12');
$history->execute([$uid]);
$historyRows = array_reverse($history->fetchAll());
$saveUserMessage = $pdo->prepare('INSERT INTO ai_chat_messages(user_id,role,message) VALUES(?,?,?)');
$saveUserMessage->execute([$uid, 'user', $message]);

$apiKey = getenv('GEMINI_API_KEY');
if (!$apiKey) {
    http_response_code(503);
    echo json_encode(['error' => 'Gemini is not configured. Add GEMINI_API_KEY to the server .env file.']);
    exit;
}

$contents = [];
foreach ($historyRows as $row) {
    $contents[] = [
        'role' => $row['role'] === 'assistant' ? 'model' : 'user',
        'parts' => [['text' => $row['message']]],
    ];
}
$contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];
$systemPrompt = "You are an accurate, supportive career assistant for a student. Use only the supplied profile, resume analysis, skills and projects; do not invent employers, degrees, qualifications or opportunities. Make every answer easy to scan: start with a direct answer, avoid dense paragraphs, use short headings and bullet or numbered lists when useful, explain technical terms simply, and finish with one practical next step when appropriate. Keep answers concise unless the user asks for detail. Adapt the format to the question instead of forcing the same template every time. Never present salary as guaranteed. \n\nStudent context:\n" . json_encode($context, JSON_UNESCAPED_UNICODE);
$model = getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite';
$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($apiKey);
$payload = [
    'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
    'contents' => $contents,
    'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 1000],
];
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
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($status !== 503 || $attempt === 1) break;
    usleep(700000);
}
if ($raw === false) {
    http_response_code(502);
    echo json_encode(['error' => 'Could not connect to Gemini. Check your internet connection and try again.', 'details' => $curlError ?: null]);
    exit;
}
if ($status < 200 || $status >= 300) {
    $providerError = json_decode($raw, true)['error']['message'] ?? '';
    $providerError = $providerError ? str_replace($apiKey, '[redacted]', $providerError) : '';
    if ($status === 503) {
        http_response_code(503);
        echo json_encode(['error' => 'Gemini is temporarily busy. Please try again in a minute.', 'details' => $providerError ?: null]);
        exit;
    }
    if ($status === 429) {
        http_response_code(429);
        echo json_encode(['error' => 'Gemini rate limit or quota reached. Please try again later or check your API quota.', 'details' => $providerError ?: null]);
        exit;
    }
    http_response_code(502);
    echo json_encode(['error' => 'Gemini rejected the request (HTTP ' . $status . ').', 'details' => $providerError ?: null]);
    exit;
}
$result = json_decode($raw, true);
$answer = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
if ($answer === '') {
    http_response_code(502);
    echo json_encode(['error' => 'The AI provider returned no answer.']);
    exit;
}
$insert = $pdo->prepare('INSERT INTO ai_chat_messages(user_id,role,message) VALUES(?,?,?)');
$insert->execute([$uid, 'assistant', $answer]);
echo json_encode(['answer' => $answer]);
