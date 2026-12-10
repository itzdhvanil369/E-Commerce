<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $desc  = trim((string) ($_POST['description'] ?? ''));
        $catId = (int) ($_POST['category_id'] ?? 0) ?: null;
        $price = (float) ($_POST['price'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 1));
        $thumb = trim((string) ($_POST['thumbnail_url'] ?? ''));
        if (!empty($_FILES['image']['tmp_name'])) {
            $uploaded = upload_product_image($_FILES['image']);
            if ($uploaded) $thumb = $uploaded;
        }
        if ($thumb === '') $thumb = 'uploads/prod_01.webp';

        if ($title !== '' && $price > 0) {
            db()->prepare('INSERT INTO products (title, description, category_id, price, thumbnail, stock, rating, images) VALUES (?, ?, ?, ?, ?, ?, 4.80, ?)')
               ->execute([$title, $desc, $catId, $price, $thumb, $stock, json_encode([$thumb])]);
            flash('success', 'Product added.');
        } else {
            flash('error', 'Title and positive price are required.');
        }
    } elseif ($action === 'update_stock') {
        $pid   = (int) ($_POST['product_id'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $price = max(1, (float) ($_POST['price'] ?? 0));
        db()->prepare('UPDATE products SET stock = ?, price = ? WHERE id = ?')->execute([$stock, $price, $pid]);
        flash('success', 'Product updated.');
    } elseif ($action === 'delete') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([$pid]);
        flash('success', 'Product deleted.');
    }
    redirect('admin/products.php');
}

$cats = get_categories();
$products = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetchAll();

$PAGE_TITLE = 'Manage Products';
include APP_ROOT . '/includes/header.php';
?>
<div class="vm-container vm-page">
  <h1>Manage Products</h1>
  <?php include __DIR__ . '/_nav.php'; ?>

  <div class="vm-card" style="padding:20px;margin-bottom:20px">
    <h3>Add New Collectible</h3>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="vm-form-grid">
        <div class="vm-field"><label>Title</label><input type="text" name="title" required></div>
        <div class="vm-field">
          <label>Category</label>
          <select name="category_id">
            <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="vm-field"><label>Price (₹)</label><input type="number" step="0.01" name="price" required></div>
        <div class="vm-field"><label>Stock</label><input type="number" name="stock" value="5" required></div>
      </div>
      <div class="vm-field"><label>Description</label><textarea name="description" rows="2" required></textarea></div>
      <div class="vm-form-grid">
        <div class="vm-field"><label>Upload Image</label><input type="file" name="image" accept="image/*"></div>
        <div class="vm-field"><label>Or Image Path / URL</label><input type="text" name="thumbnail_url" placeholder="uploads/prod_01.webp"></div>
      </div>
      <button type="submit" class="vm-btn vm-btn-primary">Add Product</button>
    </form>
  </div>

  <div class="vm-card" style="padding:20px">
    <h3>All Products (<?= count($products) ?>)</h3>
    <div class="vm-table-wrap">
      <table class="vm-table">
        <thead><tr><th>Item</th><th>Category</th><th>Price &amp; Stock</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td style="display:flex;align-items:center;gap:10px">
                <img src="<?= e(img_src($p['thumbnail'])) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:6px">
                <strong><?= e($p['title']) ?></strong>
              </td>
              <td><?= e($p['category_name'] ?? '—') ?></td>
              <td>
                <form method="post" style="display:flex;gap:6px;align-items:center">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_stock">
                  <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                  <input type="number" step="0.01" name="price" value="<?= e($p['price']) ?>" style="width:95px;padding:5px">
                  <input type="number" name="stock" value="<?= (int) $p['stock'] ?>" style="width:65px;padding:5px">
                  <button type="submit" class="vm-btn vm-btn-outline vm-btn-sm">Save</button>
                </form>
              </td>
              <td>
                <form method="post" onsubmit="return confirm('Delete this product?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="vm-btn vm-btn-danger vm-btn-sm">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include APP_ROOT . '/includes/footer.php'; ?>

