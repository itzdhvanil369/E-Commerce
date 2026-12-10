<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name  = trim((string) ($_POST['name'] ?? ''));
        $thumb = trim((string) ($_POST['thumbnail'] ?? 'uploads/prod_01.webp'));
        if ($name !== '') {
            try {
                db()->prepare('INSERT INTO categories (name, thumbnail) VALUES (?, ?)')->execute([$name, $thumb]);
                flash('success', 'Category created.');
            } catch (Throwable $ex) {
                flash('error', 'Category already exists.');
            }
        }
    } elseif ($action === 'delete') {
        $cid = (int) ($_POST['category_id'] ?? 0);
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$cid]);
        flash('success', 'Category deleted.');
    }
    redirect('admin/categories.php');
}

$cats = get_categories();
$PAGE_TITLE = 'Manage Categories';
include APP_ROOT . '/includes/header.php';
?>
<div class="vm-container vm-page">
  <h1>Manage Categories</h1>
  <?php include __DIR__ . '/_nav.php'; ?>

  <div class="vm-card" style="padding:20px;margin-bottom:20px">
    <h3>Add Category</h3>
    <form method="post" class="vm-form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="vm-field"><label>Name</label><input type="text" name="name" required></div>
      <div class="vm-field"><label>Thumbnail Path</label><input type="text" name="thumbnail" value="uploads/prod_01.webp"></div>
      <div style="display:flex;align-items:end"><button type="submit" class="vm-btn vm-btn-primary">Add Category</button></div>
    </form>
  </div>

  <div class="vm-card" style="padding:20px">
    <div class="vm-table-wrap">
      <table class="vm-table">
        <thead><tr><th>Category</th><th>Products</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($cats as $c): ?>
            <tr>
              <td><strong><?= e($c['name']) ?></strong></td>
              <td><?= (int) $c['product_count'] ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Delete category?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="category_id" value="<?= (int) $c['id'] ?>">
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

