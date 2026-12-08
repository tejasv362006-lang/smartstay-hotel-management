<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';
require_once __DIR__ . '/database.php';

define('APP_NAME', 'SmartStay');
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);
define('CURRENCY', '₹');

date_default_timezone_set('Asia/Kolkata');

// Never show errors to visitors; log them instead.
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

/** Base URL path, e.g. "/SmartStay" locally or "" on a subdomain root. Works in subfolders. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $doc  = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $root = realpath(ROOT_PATH) ?: ROOT_PATH;
        $doc  = str_replace('\\', '/', $doc);
        $root = str_replace('\\', '/', $root);
        $base = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
        $base = rtrim($base, '/');
    }
    return $base;
}

/** Absolute URL for a project path: url('login.php') */
function url(string $path = ''): string
{
    $configured = env('APP_URL');
    $prefix = $configured ? rtrim($configured, '/') : base_path();
    return $prefix . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

// ---- Secure session ----
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('SMARTSTAYSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();

    // idle timeout: 30 minutes
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
