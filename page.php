<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';

$p = $_GET['p'] ?? 'about';
$pages = [
    'about'   => ['About Us', 'E-Commerce Platform is a curated collectibles & vintage goods marketplace built with PHP & MySQL. Every item is vetted for authenticity and quality.'],
    'privacy' => ['Privacy Policy', 'We respect your privacy. Your personal details and shipping addresses are used solely to fulfill your collectible orders.'],
    'terms'   => ['Terms & Conditions', 'All collectibles are sold subject to availability. Promo codes are valid for active campaigns only.'],
    'returns' => ['Returns Policy', 'Items may be returned within 7 days of delivery if damaged or not as described.'],
];
[$title, $body] = $pages[$p] ?? $pages['about'];

$PAGE_TITLE = $title;
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page" style="max-width:780px">
  <div class="vm-card" style="padding:32px">
    <h1><?= e($title) ?></h1>
    <p style="line-height:1.7;margin-top:12px"><?= e($body) ?></p>
  </div>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
