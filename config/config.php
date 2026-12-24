<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Baku');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = (
    PHP_SAPI === 'cli'
    || $host === ''
    || str_contains($host, 'localhost')
    || str_starts_with($host, '127.0.0.1')
);

if ($isLocal) {
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'yusif_taskflow_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'mysql-ryusif.alwaysdata.net');
    define('DB_NAME', 'ryusif_taskflow');
    define('DB_USER', 'ryusif');
    define('DB_PASS', 'CHANGE_ME');
}

define('DB_CHARSET', 'utf8mb4');
define('IS_LOCAL', $isLocal);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function pop_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function is_valid_date(?string $date): bool
{
    if ($date === null || $date === '') {
        return true;
    }
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function redirect_to(string $path): void
{
    header('Location: ' . $path);
    exit;
}
