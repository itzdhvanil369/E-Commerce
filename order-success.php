<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';
require_login();

$u       = current_user();
$orderId = (int) ($_GET['id'] ?? 0);

if (isset($_GET['stripe']) && $_GET['stripe'] === '1') {
    mark_order_paid($orderId, (int) $u['id']);
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$orderId, (int) $u['id']]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

$PAGE_TITLE = 'Order Confirmed';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page" style="max-width:640px;text-align:center">
  <div class="vm-card" style="padding:40px">
    <div style="font-size:48px;margin-bottom:10px">✅</div>
    <h1>Order Confirmed!</h1>
    <p class="vm-muted">Thank you, <?= e($u['firstName']) ?>. Your order <strong>#<?= (int) $order['id'] ?></strong> has been placed.</p>
    <p style="margin:16px 0">
      <strong>Total:</strong> <?= e(format_price($order['totalAmount'])) ?> ·
      <strong>Method:</strong> <?= e(strtoupper($order['paymentMethod'])) ?> ·
      <strong>Status:</strong> <?= e(ucfirst($order['orderStatus'])) ?>
    </p>
    <div style="display:flex;gap:12px;justify-content:center;margin-top:20px">
      <a href="<?= e(url('orders.php')) ?>" class="vm-btn vm-btn-primary">View My Orders</a>
      <a href="<?= e(url('products.php')) ?>" class="vm-btn vm-btn-outline">Continue Shopping</a>
    </div>
  </div>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>

