<?php
/**
 * E-Commerce Platform - Database connection (PDO)
 * ---------------------------------------
 * XAMPP defaults: host localhost, user root, empty password.
 * Change the constants below if your MySQL setup differs.
 */

define('DB_HOST',    'sql301.infinityfree.com');
define('DB_NAME',    'if0_43658806_vaultmarket');
define('DB_USER',    'roif0_43658806');
define('DB_PASS',    '2ZzXb54GGqi');          // XAMPP default is an empty password
define('DB_CHARSET', 'utf8mb4');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE                  => PDO::ERRMODE_EXCEPTION,   // throw on SQL errors
            PDO::ATTR_DEFAULT_FETCH_MODE       => PDO::FETCH_ASSOC,         // fetch as assoc arrays
            PDO::ATTR_EMULATE_PREPARES         => false,                    // real prepared statements
        ]
    );
} catch (PDOException $e) {
    error_log('E-Commerce Platform DB connection error: ' . $e->getMessage());
    http_response_code(500);
    // Build a document-root-relative link to setup.php so it works no matter
    // which page (any folder depth) triggered the connection failure.
    $doc  = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $app  = rtrim(str_replace('\\', '/', (string) realpath(__DIR__ . '/..')), '/');
    $base = ($doc !== '' && strpos($app, $doc) === 0) ? substr($app, strlen($doc)) : '';
    $setupUrl = $base . '/setup.php';
    $hint = '';
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        $hint = '<p style="margin-top:12px">The database <code>vaultmarket</code> does not exist yet. '
              . 'Run the one-click installer: <a href="' . htmlspecialchars($setupUrl, ENT_QUOTES, 'UTF-8') . '" style="color:#0e7560;font-weight:600">setup.php</a> '
              . 'or import <code>database/vaultmarket.sql</code> in phpMyAdmin.</p>';
    } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
        $hint = '<p style="margin-top:12px">Check database credentials in <code>config/database.php</code>.</p>';
    } else {
        $hint = '<p style="margin-top:12px">Is MySQL running in the XAMPP Control Panel?</p>';
    }
    $debugDetails = (defined('APP_DEBUG') && APP_DEBUG)
        ? '<p style="font-size:12px;color:#98a5b3;margin-top:18px">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        : '<p style="font-size:12px;color:#98a5b3;margin-top:18px">Error details were logged to the server error log.</p>';
    die('<!DOCTYPE html><html><head><meta charset="utf-8"><title>E-Commerce Platform - Database Error</title>
        <style>body{font-family:system-ui,Arial,sans-serif;background:#f4f6f8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
        .box{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:36px 42px;max-width:520px;box-shadow:0 8px 30px rgba(20,40,60,.08)}
        h1{color:#c0392b;font-size:20px;margin:0 0 8px}p{color:#5d6b7a;line-height:1.6}code{background:#f0f3f6;padding:2px 6px;border-radius:5px}</style></head>
        <body><div class="box"><h1>&#9888; Database connection failed</h1>
        <p>E-Commerce Platform could not connect to MySQL.</p>' . $hint . $debugDetails . '</div></body></html>');
}
