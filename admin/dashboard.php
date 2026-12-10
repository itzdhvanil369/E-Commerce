<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

$totalRevenue = (float) db()->query('SELECT COALESCE(SUM(totalAmount), 0) FROM orders WHERE orderStatus != "cancelled"')->fetchColumn();
$totalOrders  = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalProds   = (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalUsers   = (int) db()->query('SELECT COUNT(*) FROM users WHERE role = "user"')->fetchColumn();
$recentOrders = db()->query(
    'SELECT o.*, u.firstName, u.lastName, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.createdAt DESC LIMIT 6'
)->fetchAll();

$PAGE_TITLE = 'Admin Dashboard';
include APP_ROOT . '/includes/header.php';
?>
<div class="vm-container vm-page">
  <h1>Admin Dashboard</h1>
  <?php include __DIR__ . '/_nav.php'; ?>

  <div class="vm-stats-grid">
    <div class="vm-card vm-stat-card"><span>Total Revenue</span><strong><?= e(format_price($totalRevenue)) ?></strong></div>
    <div class="vm-card vm-stat-card"><span>Total Orders</span><strong><?= $totalOrders ?></strong></div>
    <div class="vm-card vm-stat-card"><span>Products</span><strong><?= $totalProds ?></strong></div>
    <div class="vm-card vm-stat-card"><span>Customers</span><strong><?= $totalUsers ?></strong></div>
  </div>

  <div class="vm-card" style="padding:20px;margin-top:20px">
    <h3>Recent Orders</h3>
    <div class="vm-table-wrap">
      <table class="vm-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php if (!$recentOrders): ?>
            <tr><td colspan="6" class="vm-muted" style="text-align:center">No orders yet.</td></tr>
          <?php else: foreach ($recentOrders as $o): ?>
            <tr>
              <td>#<?= (int) $o['id'] ?></td>
              <td><?= e(trim($o['firstName'] . ' ' . $o['lastName'])) ?></td>
              <td><?= e(format_price($o['totalAmount'])) ?></td>
              <td><?= e(strtoupper($o['paymentMethod'])) ?> (<?= e($o['paymentStatus']) ?>)</td>
              <td><span class="vm-pill"><?= e(ucfirst($o['orderStatus'])) ?></span></td>
              <td><?= e(date('d M Y', strtotime($o['createdAt']))) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include APP_ROOT . '/includes/footer.php'; ?>
