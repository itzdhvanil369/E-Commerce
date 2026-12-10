<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';

$categories = get_categories();
$products   = db()->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     ORDER BY p.id DESC LIMIT 12'
)->fetchAll();

$bannerProduct = $products[0] ?? null;
$PAGE_TITLE = 'Home';
include APP_ROOT . '/includes/header.php';
?>

<section class="vm-hero">
  <div class="vm-container vm-hero-inner">
    <div class="vm-hero-text">
      <span class="vm-hero-kicker">CURATED COLLECTIBLES MARKETPLACE</span>
      <h1>Discover Rare.<br>Own Extraordinary.</h1>
      <p>Authentic vintage watches, graded coins, classic cameras, and rare trading cards—vetted and delivered to your door.</p>
      <div class="vm-hero-actions">
        <a href="<?= e(url('products.php')) ?>" class="vm-btn vm-btn-light">Shop Collectibles</a>
        <a href="<?= e(url('page.php?p=about')) ?>" class="vm-btn vm-btn-outline-light">Learn More</a>
      </div>
    </div>
    <?php if ($bannerProduct): ?>
      <div class="vm-hero-img">
        <img src="<?= e(img_src($bannerProduct['thumbnail'])) ?>" alt="<?= e($bannerProduct['title']) ?>">
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="vm-section">
  <div class="vm-container">
    <div class="vm-sec-head">
      <h2>Shop by Category</h2>
      <a href="<?= e(url('products.php')) ?>" class="vm-link">View All &rarr;</a>
    </div>
    <div class="vm-cat-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(url('products.php?category=' . (int) $cat['id'])) ?>" class="vm-cat-card">
          <img src="<?= e(img_src($cat['thumbnail'])) ?>" alt="<?= e($cat['name']) ?>">
          <div class="vm-cat-overlay">
            <strong><?= e($cat['name']) ?></strong>
            <span><?= (int) $cat['product_count'] ?> items</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="vm-section">
  <div class="vm-container">
    <div class="vm-sec-head">
      <h2>Popular Collectibles</h2>
      <a href="<?= e(url('products.php')) ?>" class="vm-link">Explore Catalog &rarr;</a>
    </div>
    <div class="vm-prod-grid">
      <?php foreach ($products as $p): ?>
        <div class="vm-prod-card">
          <a href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>" class="vm-prod-thumb">
            <img src="<?= e(img_src($p['thumbnail'])) ?>" alt="<?= e($p['title']) ?>">
            <?php if ((int) $p['stock'] <= 0): ?><span class="vm-stock-tag">Out of Stock</span><?php endif; ?>
          </a>
          <div class="vm-prod-body">
            <span class="vm-prod-cat"><?= e($p['category_name'] ?? 'Collectible') ?></span>
            <a href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>" class="vm-prod-title"><?= e($p['title']) ?></a>
            <div class="vm-prod-foot">
              <strong class="vm-price"><?= e(format_price($p['price'])) ?></strong>
              <?php if ((int) $p['stock'] > 0): ?>
                <button type="button" class="vm-btn vm-btn-primary vm-btn-sm" onclick="addToCart(<?= (int) $p['id'] ?>, 1)">Add to Cart</button>
              <?php else: ?>
                <span class="vm-muted" style="font-size:12px">Sold out</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include APP_ROOT . '/includes/footer.php'; ?>
