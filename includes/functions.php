<?php
if (session_status() === PHP_SESSION_NONE) session_start();
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function logged_in(): bool { return isset($_SESSION['user_id']); }
function require_login(): void {
    if (!logged_in()) { header('Location: index.php'); exit; }
}
function current_user_name(): string { return $_SESSION['user_name'] ?? 'Student'; }
function redirect(string $url): void { header("Location: $url"); exit; }
