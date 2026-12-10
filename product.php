<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';

$id = (int) ($_GET['id'] ?? 0);
$p  = get_product($id);
if (!$p) {
    flash('error', 'Product not found.');
    redirect('products.php');
}

$relatedStmt = db()->prepare(
    'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id != ? ORDER BY p.id DESC LIMIT 4'
);
$relatedStmt->execute([(int) $p['category_id'], $id]);
$related = $relatedStmt->fetchAll();

$PAGE_TITLE = $p['title'];
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page">
  <div class="vm-single-grid">
    <div class="vm-single-media">
      <img src="<?= e(img_src($p['thumbnail'])) ?>" alt="<?= e($p['title']) ?>">
    </div>
    <div class="vm-single-info">
      <span class="vm-prod-cat"><?= e($p['category_name'] ?? 'Collectible') ?></span>
      <h1><?= e($p['title']) ?></h1>
      <div class="vm-single-price"><?= e(format_price($p['price'])) ?></div>
      <p class="vm-single-desc"><?= nl2br(e($p['description'])) ?></p>

      <div class="vm-single-meta">
        <span><strong>Availability:</strong> <?= (int) $p['stock'] > 0 ? (int) $p['stock'] . ' in stock' : 'Out of stock' ?></span>
        <span><strong>Rating:</strong> ★ <?= number_format((float) $p['rating'], 1) ?> / 5.0</span>
      </div>

      <?php if ((int) $p['stock'] > 0): ?>
        <div class="vm-qty-row">
          <div class="vm-qty-box">
            <button type="button" onclick="const q=document.getElementById('spQty'); q.value=Math.max(1, (+q.value||1)-1)">-</button>
            <input type="number" id="spQty" value="1" min="1" max="<?= (int) $p['stock'] ?>">
            <button type="button" onclick="const q=document.getElementById('spQty'); q.value=Math.min(<?= (int) $p['stock'] ?>, (+q.value||1)+1)">+</button>
          </div>
          <button type="button" class="vm-btn vm-btn-primary" onclick="addToCart(<?= (int) $p['id'] ?>, +document.getElementById('spQty').value)">
            Add to Cart
          </button>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($related): ?>
    <section class="vm-section" style="padding-bottom:0">
      <h2>Related Collectibles</h2>
      <div class="vm-prod-grid">
        <?php foreach ($related as $rp): ?>
          <div class="vm-prod-card">
            <a href="<?= e(url('product.php?id=' . (int) $rp['id'])) ?>" class="vm-prod-thumb">
              <img src="<?= e(img_src($rp['thumbnail'])) ?>" alt="<?= e($rp['title']) ?>">
            </a>
            <div class="vm-prod-body">
              <span class="vm-prod-cat"><?= e($rp['category_name'] ?? '') ?></span>
              <a href="<?= e(url('product.php?id=' . (int) $rp['id'])) ?>" class="vm-prod-title"><?= e($rp['title']) ?></a>
              <div class="vm-prod-foot">
                <strong class="vm-price"><?= e(format_price($rp['price'])) ?></strong>
                <button type="button" class="vm-btn vm-btn-primary vm-btn-sm" onclick="addToCart(<?= (int) $rp['id'] ?>, 1)">Add</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
