<?php
/**
 * E-Commerce Platform - Clean One-Click Database Setup
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'vaultmarket';

$msg = '';
$err = '';

if (isset($_GET['run']) && $_GET['run'] === '1') {
    try {
        $pdo = new PDO("mysql:host={$DB_HOST};charset=utf8mb4", $DB_USER, $DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $sql = file_get_contents(__DIR__ . '/database/vaultmarket.sql');
        $pdo->exec($sql);
        $msg = 'Database "vaultmarket" created and seeded successfully! Login with admin@vaultmarket.com / password or user@vaultmarket.com / password.';
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>E-Commerce Platform Setup</title>
  <style>
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6f8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
    .card{background:#fff;padding:32px;border-radius:14px;max-width:520px;box-shadow:0 10px 30px rgba(0,0,0,.08);border:1px solid #e5e7eb}
    h1{margin:0 0 8px;font-size:1.5rem}
    p{color:#4b5563;line-height:1.5}
    .btn{display:inline-block;padding:12px 20px;background:#0e7560;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;margin-top:12px}
    .ok{background:#e6f6ee;color:#0e7560;padding:12px;border-radius:8px;margin:14px 0}
    .err{background:#fdebeb;color:#c0392b;padding:12px;border-radius:8px;margin:14px 0}
  </style>
</head>
<body>
  <div class="card">
    <h1>E-Commerce Platform Database Setup</h1>
    <p>This will create the clean <strong>vaultmarket</strong> database (<code>users</code>, <code>categories</code>, <code>products</code>, <code>cart_items</code>, <code>orders</code>, <code>order_items</code>, <code>promo_codes</code>) and seed collectibles sample data.</p>
    <?php if ($msg): ?><div class="ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <a class="btn" href="?run=1">Run Setup</a>
    <a class="btn" style="background:#17222c;margin-left:8px" href="index.php">Open Storefront</a>
  </div>
</body>
</html>
