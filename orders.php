<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';
require_login();

$u = current_user();
$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY createdAt DESC');
$stmt->execute([(int) $u['id']]);
$orders = $stmt->fetchAll();

$PAGE_TITLE = 'My Orders';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page">
  <h1>My Orders</h1>
  <?php if (!$orders): ?>
    <div class="vm-card" style="padding:40px;text-align:center">
      <p class="vm-muted">You haven't placed any orders yet.</p>
      <a href="<?= e(url('products.php')) ?>" class="vm-btn vm-btn-primary">Browse Collectibles</a>
    </div>
  <?php else: ?>
    <?php foreach ($orders as $o):
      $itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
      $itemsStmt->execute([(int) $o['id']]);
      $items = $itemsStmt->fetchAll();
    ?>
      <div class="vm-card" style="padding:20px;margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;border-bottom:1px solid var(--border);padding-bottom:12px;margin-bottom:12px">
          <div>
            <strong>Order #<?= (int) $o['id'] ?></strong>
            <span class="vm-muted" style="margin-left:10px"><?= e(date('d M Y, h:i A', strtotime($o['createdAt']))) ?></span>
          </div>
          <div>
            <span class="vm-pill"><?= e(ucfirst($o['orderStatus'])) ?></span>
            <span class="vm-pill"><?= e(strtoupper($o['paymentMethod'])) ?>: <?= e(ucfirst($o['paymentStatus'])) ?></span>
            <strong style="margin-left:10px"><?= e(format_price($o['totalAmount'])) ?></strong>
          </div>
        </div>
        <?php foreach ($items as $it): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:6px 0">
            <img src="<?= e(img_src($it['thumbnail'])) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:6px">
            <div style="flex:1"><?= e($it['title']) ?> <span class="vm-muted">&times; <?= (int) $it['quantity'] ?></span></div>
            <strong><?= e(format_price($it['price'] * $it['quantity'])) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>

