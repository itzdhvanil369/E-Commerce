<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status  = $_POST['orderStatus'] ?? 'pending';
    $payStat = $_POST['paymentStatus'] ?? 'pending';
    $allowedO = ['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'];
    $allowedP = ['pending', 'received', 'cancelled'];
    if (in_array($status, $allowedO, true) && in_array($payStat, $allowedP, true)) {
        db()->prepare('UPDATE orders SET orderStatus = ?, paymentStatus = ? WHERE id = ?')
           ->execute([$status, $payStat, $orderId]);
        flash('success', 'Order #' . $orderId . ' updated.');
    }
    redirect('admin/orders.php');
}

$orders = db()->query(
    'SELECT o.*, u.firstName, u.lastName, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.createdAt DESC'
)->fetchAll();

$PAGE_TITLE = 'Manage Orders';
include APP_ROOT . '/includes/header.php';
?>
<div class="vm-container vm-page">
  <h1>Manage Orders</h1>
  <?php include __DIR__ . '/_nav.php'; ?>

  <div class="vm-card" style="padding:20px">
    <div class="vm-table-wrap">
      <table class="vm-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Method</th><th>Order &amp; Payment Status</th></tr></thead>
        <tbody>
          <?php if (!$orders): ?>
            <tr><td colspan="5" class="vm-muted" style="text-align:center">No orders yet.</td></tr>
          <?php else: foreach ($orders as $o): ?>
            <tr>
              <td>#<?= (int) $o['id'] ?><br><small class="vm-muted"><?= e(date('d M Y', strtotime($o['createdAt']))) ?></small></td>
              <td><?= e(trim($o['firstName'] . ' ' . $o['lastName'])) ?><br><small class="vm-muted"><?= e($o['email']) ?></small></td>
              <td>
                <strong><?= e(format_price($o['totalAmount'])) ?></strong>
                <?php if ((float) $o['discount'] > 0): ?><br><small class="vm-text-ok">-<?= e(format_price($o['discount'])) ?> (<?= e($o['promoCode']) ?>)</small><?php endif; ?>
              </td>
              <td><?= e(strtoupper($o['paymentMethod'])) ?></td>
              <td>
                <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                  <select name="orderStatus" style="padding:5px">
                    <?php foreach (['pending','confirmed','dispatched','delivered','cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $o['orderStatus'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="paymentStatus" style="padding:5px">
                    <?php foreach (['pending','received','cancelled'] as $pst): ?>
                      <option value="<?= $pst ?>" <?= $o['paymentStatus'] === $pst ? 'selected' : '' ?>>Pay: <?= ucfirst($pst) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="vm-btn vm-btn-primary vm-btn-sm">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include APP_ROOT . '/includes/footer.php'; ?>
