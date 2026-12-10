<?php
$cur = basename($_SERVER['SCRIPT_NAME']);
$links = [
    'dashboard.php'   => 'Dashboard',
    'products.php'    => 'Products',
    'categories.php'  => 'Categories',
    'orders.php'      => 'Orders',
    'promo-codes.php' => 'Promo Codes & Stripe',
    'users.php'       => 'Users',
];
?>
<div class="vm-admin-nav">
  <?php foreach ($links as $file => $label): ?>
    <a href="<?= e(url('admin/' . $file)) ?>" class="<?= $cur === $file ? 'active' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

