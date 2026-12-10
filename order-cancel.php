<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';
require_login();

$u       = current_user();
$orderId = (int) ($_GET['id'] ?? 0);
if ($orderId > 0) {
    db()->prepare('UPDATE orders SET orderStatus = "cancelled", paymentStatus = "cancelled" WHERE id = ? AND user_id = ? AND paymentStatus = "pending"')
       ->execute([$orderId, (int) $u['id']]);
}

$PAGE_TITLE = 'Payment Cancelled';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page" style="max-width:600px;text-align:center">
  <div class="vm-card" style="padding:40px">
    <div style="font-size:48px;margin-bottom:10px">❌</div>
    <h1>Payment Cancelled</h1>
    <p class="vm-muted">Your card payment was cancelled. Your cart items are still saved if you want to try again.</p>
    <a href="<?= e(url('checkout.php')) ?>" class="vm-btn vm-btn-primary" style="margin-top:16px">Return to Checkout</a>
  </div>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>

