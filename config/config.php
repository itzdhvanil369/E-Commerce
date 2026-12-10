<?php
/**
 * E-Commerce Platform - Application bootstrap
 * ------------------------------------
 * Every page starts with:
 *     $BASE = '';          // or '../' for pages inside a sub-folder
 *     require_once __DIR__ . '/config/config.php';
 *
 * Handles: sessions, error reporting, constants, DB, helper library,
 * security headers, current-user loading, maintenance mode.
 */

/* ------------------------------ Sessions --------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_name('VMSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,          // not accessible from JavaScript
        'samesite' => 'Lax',         // CSRF reinforcement
    ]);
    session_start();
}

/* ------------------------------ Environment ------------------------------ */
define('APP_DEBUG', true);error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Kolkata');

if (!APP_DEBUG && PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $ex): void {
        error_log('E-Commerce Platform uncaught exception: ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
        if (!headers_sent()) {
            http_response_code(500);
        }
        $acceptJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false;
        if ($acceptJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => false, 'error' => 'An unexpected server error occurred. Please try again.']);
            exit;
        }
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<title>Service Notice Â· E-Commerce Platform</title>'
           . '<style>body{font-family:system-ui,Arial,sans-serif;background:#f4f6f8;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}'
           . '.box{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:34px 38px;max-width:480px;box-shadow:0 8px 30px rgba(20,40,60,.08)}'
           . 'h1{color:#0e7560;margin:0 0 10px;font-size:1.35rem}p{color:#5d6b7a;line-height:1.6}a{display:inline-block;margin-top:12px;padding:9px 16px;background:#0e7560;color:#fff;border-radius:8px;text-decoration:none;font-weight:600}</style>'
           . '</head><body><div class="box"><h1>Unable to process request</h1>'
           . '<p>An unexpected error occurred while processing your request. The issue has been logged cleanly without exposing sensitive details.</p>'
           . '<a href="javascript:history.back()">Go Back</a></div></body></html>';
        exit;
    });
}

/* ------------------------------ Constants -------------------------------- */
define('APP_ROOT',            dirname(__DIR__));
define('UPLOAD_DIR',          APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_URL',          'uploads/');
define('MAX_UPLOAD_MB',       5);        // per image
define('MAX_PRODUCT_IMAGES',  6);        // per listing
define('ALLOWED_IMAGE_MIMES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

/* Pages inside a sub-folder set $BASE='../' before including this file.    */
if (!isset($BASE)) { $BASE = ''; }
$GLOBALS['BASE'] = $BASE;

/* ------------------------------ Core includes ---------------------------- */
require_once __DIR__ . '/database.php';
$GLOBALS['PDO'] = $pdo;
require_once APP_ROOT . '/includes/functions.php';

/* ------------------------------ Security headers ------------------------- */
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

/* ------------------------------ Current user ----------------------------- */
$GLOBALS['CURRENT_USER'] = current_user();

/* ------------------------------ Maintenance mode ------------------------- */
// Admins bypass maintenance; login/logout must stay reachable.
if (get_setting('maintenance_mode', '0') === '1') {
    $u = $GLOBALS['CURRENT_USER'];
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $exempt = false;
    foreach (['auth/login.php', 'auth/logout.php', 'auth/forgot-password.php', 'auth/reset-password.php', 'maintenance.php', 'api/placeholder.php'] as $ok) {
        if (substr($script, -strlen($ok)) === $ok) { $exempt = true; break; }
    }
    if (!$exempt && (!$u || $u['role'] !== 'admin')) {
        redirect('maintenance.php');
    }
}
