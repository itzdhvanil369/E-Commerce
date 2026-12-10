<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';

$catId = (int) ($_GET['category'] ?? 0);
$q     = trim((string) ($_GET['q'] ?? ''));
$sort  = $_GET['sort'] ?? 'newest';

$where  = [];
$params = [];
if ($catId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catId;
}
if ($q !== '') {
    $where[]  = '(p.title LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    default      => 'p.id DESC',
};

$sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY ' . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products   = $stmt->fetchAll();
$categories = get_categories();

$PAGE_TITLE = 'Shop Collectibles';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page">
  <div class="vm-filter-bar">
    <h1><?= $q !== '' ? 'Results for "' . e($q) . '"' : 'All Collectibles' ?> <small class="vm-muted">(<?= count($products) ?>)</small></h1>
    <form method="get" class="vm-filter-form">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search...">
      <select name="category" onchange="this.form.submit()">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort" onchange="this.form.submit()">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
      </select>
      <button type="submit" class="vm-btn vm-btn-primary vm-btn-sm">Filter</button>
    </form>
  </div>

  <?php if (!$products): ?>
    <div class="vm-card" style="padding:40px;text-align:center">
      <p class="vm-muted">No collectibles matched your filter.</p>
      <a href="<?= e(url('products.php')) ?>" class="vm-btn vm-btn-primary">Reset Filters</a>
    </div>
  <?php else: ?>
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
  <?php endif; ?>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
