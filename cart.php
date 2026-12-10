<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';

$u       = current_user();
$summary = get_cart_summary($u ? (int) $u['id'] : null);

$PAGE_TITLE = 'Shopping Cart';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page">
  <h1>Your Shopping Cart</h1>

  <?php if (!$summary['items']): ?>
    <div class="vm-card" style="padding:48px;text-align:center">
      <p class="vm-muted">Your cart is empty.</p>
      <a href="<?= e(url('products.php')) ?>" class="vm-btn vm-btn-primary">Return to Shop</a>
    </div>
  <?php else: ?>
    <div class="vm-checkout-grid">
      <div class="vm-card">
        <?php foreach ($summary['items'] as $it): ?>
          <div class="vm-cart-row">
            <img src="<?= e(img_src($it['thumbnail'])) ?>" alt="">
            <div style="flex:1">
              <a href="<?= e(url('product.php?id=' . (int) $it['product_id'])) ?>" style="font-weight:600"><?= e($it['title']) ?></a>
              <div class="vm-muted"><?= e(format_price($it['unit_price'])) ?> each</div>
            </div>
            <div class="vm-qty-box">
              <button type="button" onclick="updateCartQty(<?= (int) $it['product_id'] ?>, <?= (int) $it['quantity'] - 1 ?>, true)">-</button>
              <input type="text" value="<?= (int) $it['quantity'] ?>" readonly>
              <button type="button" onclick="updateCartQty(<?= (int) $it['product_id'] ?>, <?= (int) $it['quantity'] + 1 ?>, true)">+</button>
            </div>
            <strong style="min-width:95px;text-align:right"><?= e(format_price($it['line_total'])) ?></strong>
            <button type="button" class="vm-btn vm-btn-danger vm-btn-sm" onclick="updateCartQty(<?= (int) $it['product_id'] ?>, 0, true)">Remove</button>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="vm-card vm-summary-card">
        <h3>Order Summary</h3>
        <div class="vm-sum-row"><span>Subtotal</span><strong><?= e(format_price($summary['subtotal'])) ?></strong></div>
        <?php if ($summary['discount'] > 0): ?>
          <div class="vm-sum-row"><span>Discount (<?= e($summary['promo_code']) ?>)</span><strong class="vm-text-ok">-<?= e(format_price($summary['discount'])) ?></strong></div>
        <?php endif; ?>
        <div class="vm-sum-row vm-sum-total"><span>Total</span><strong><?= e(format_price($summary['total'])) ?></strong></div>
        <a href="<?= e(url('checkout.php')) ?>" class="vm-btn vm-btn-primary vm-btn-block">Proceed to Checkout</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
