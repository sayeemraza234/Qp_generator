<?php

if (session_status() === PHP_SESSION_NONE) {
    $sessionDir = __DIR__ . '/../uploads/sessions';
    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0777, true);
    }

    if (session_name() !== 'MCQ_SESSID') {
        session_name('MCQ_SESSID');
    }

    if (is_dir($sessionDir)) {
        session_save_path($sessionDir);
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    $cookieParams = [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
    'samesite' => 'Lax',
    ];

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($cookieParams);
    } else {
        session_set_cookie_params(
            $cookieParams['lifetime'],
            $cookieParams['path'] . '; samesite=' . $cookieParams['samesite'],
            $cookieParams['domain'],
            $cookieParams['secure'],
            $cookieParams['httponly']
        );
    }

    session_start();
}

if (!isset($_SESSION['faculty_id']) && isset($_SESSION['id'])) {
    $_SESSION['faculty_id'] = (int) $_SESSION['id'];
}

// Define the base URL once so helpers can build absolute redirects reliably.
// NOTE: This must match the folder under XAMPP's `htdocs` (e.g. `projects`)
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/projects/Qp_generator/');
}

// Enable creating Forms as a Quiz and marking correct answers via the API.
// Set to false if you want to keep the previous behaviour (no quiz settings).
if (!defined('ENABLE_GOOGLE_FORMS_QUIZ')) {
    define('ENABLE_GOOGLE_FORMS_QUIZ', true);
}
ini_set('session.cookie_path', '/');

function app_url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $trimmed = ltrim($path, '/');
    return $trimmed === '' ? $base . '/' : $base . '/' . $trimmed;
}

function go(string $path): void
{
    $target = preg_match('/^https?:\/\//i', $path) ? $path : app_url($path);
    header('Location: ' . $target);
    exit;
}

function log_oauth(string $message, array $context = []): void
{
    $logFile = __DIR__ . '/../uploads/oauth.log';
    $logDir = dirname($logFile);

    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }

    $defaults = [
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'faculty_id' => $_SESSION['faculty_id'] ?? ($_SESSION['id'] ?? null),
        'session_id' => session_id() ?: null,
    ];

    $context = array_merge($defaults, $context);

    $pairs = [];
    foreach ($context as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }
        $pairs[] = $key . '=' . (is_scalar($value) ? (string) $value : json_encode($value));
    }

    $line = '[OAUTH] ' . date('c') . ' ' . $message;
    if (!empty($pairs)) {
        $line .= ' | ' . implode(' ', $pairs);
    }
    $line .= PHP_EOL;

    error_log($line, 3, $logFile);

    $maxSize = 1048576; // 1MB rotation limit
    if (file_exists($logFile) && filesize($logFile) > $maxSize) {
        $backup = $logFile . '.1';
        @unlink($backup);
        @rename($logFile, $backup);
    }
}

function tail_oauth_log(int $lines = 50): string
{
    $logFile = __DIR__ . '/../uploads/oauth.log';
    if (!file_exists($logFile)) {
        return '';
    }

    $buffer = file($logFile, FILE_IGNORE_NEW_LINES);
    if ($buffer === false) {
        return '';
    }

    $tail = array_slice($buffer, -$lines);
    return implode("\n", $tail);
}

