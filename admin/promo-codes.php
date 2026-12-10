<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $code  = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($_POST['promocode'] ?? ''))));
        $type  = ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $value = max(0.01, (float) ($_POST['discount_value'] ?? 10));
        if ($code !== '') {
            try {
                db()->prepare('INSERT INTO promo_codes (promocode, discount_type, discount_value, is_active) VALUES (?, ?, ?, 1)')
                   ->execute([$code, $type, $value]);
                flash('success', "Promo code {$code} created.");
            } catch (Throwable $e) {
                flash('error', 'Promo code already exists.');
            }
        }
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE promo_codes SET is_active = 1 - is_active WHERE id = ?')->execute([(int) $_POST['id']]);
        flash('success', 'Promo status updated.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM promo_codes WHERE id = ?')->execute([(int) $_POST['id']]);
        flash('success', 'Promo deleted.');
    } elseif ($action === 'stripe') {
        $stmt = db()->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $stmt->execute(['stripe_publishable_key', trim((string) ($_POST['stripe_publishable_key'] ?? ''))]);
        $stmt->execute(['stripe_secret_key', trim((string) ($_POST['stripe_secret_key'] ?? ''))]);
        flash('success', 'Stripe keys saved.');
    }
    redirect('admin/promo-codes.php');
}

$promos    = db()->query('SELECT * FROM promo_codes ORDER BY createdAt DESC')->fetchAll();
$stripePub = get_setting('stripe_publishable_key', '');
$stripeSec = get_setting('stripe_secret_key', '');

$PAGE_TITLE = 'Promo Codes & Stripe';
include APP_ROOT . '/includes/header.php';
?>
<div class="vm-container vm-page">
  <h1>Promo Codes &amp; Stripe</h1>
  <?php include __DIR__ . '/_nav.php'; ?>

  <div class="vm-checkout-grid" style="margin-bottom:20px">
    <div class="vm-card" style="padding:20px">
      <h3>Create Promo Code</h3>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="vm-form-grid">
          <div class="vm-field"><label>Code</label><input type="text" name="promocode" placeholder="VAULT20" required style="text-transform:uppercase"></div>
          <div class="vm-field">
            <label>Type</label>
            <select name="discount_type"><option value="percent">Percent (%)</option><option value="fixed">Fixed (₹)</option></select>
          </div>
          <div class="vm-field"><label>Value</label><input type="number" step="0.01" name="discount_value" value="10" required></div>
        </div>
        <button type="submit" class="vm-btn vm-btn-primary">Create Promo</button>
      </form>
    </div>

    <div class="vm-card" style="padding:20px">
      <h3>Stripe API Keys</h3>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="stripe">
        <div class="vm-field"><label>Publishable Key</label><input type="text" name="stripe_publishable_key" value="<?= e($stripePub) ?>" placeholder="pk_test_..."></div>
        <div class="vm-field"><label>Secret Key</label><input type="password" name="stripe_secret_key" value="<?= e($stripeSec) ?>" placeholder="sk_test_..."></div>
        <button type="submit" class="vm-btn vm-btn-primary">Save Stripe Config</button>
      </form>
    </div>
  </div>

  <div class="vm-card" style="padding:20px">
    <div class="vm-table-wrap">
      <table class="vm-table">
        <thead><tr><th>Code</th><th>Discount</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($promos as $p): ?>
            <tr>
              <td><strong><?= e($p['promocode']) ?></strong></td>
              <td><?= $p['discount_type'] === 'percent' ? e($p['discount_value']) . '%' : e(format_price($p['discount_value'])) ?></td>
              <td><span class="vm-pill"><?= (int) $p['is_active'] ? 'Active' : 'Disabled' ?></span></td>
              <td style="display:flex;gap:6px">
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="vm-btn vm-btn-outline vm-btn-sm"><?= (int) $p['is_active'] ? 'Disable' : 'Enable' ?></button></form>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="vm-btn vm-btn-danger vm-btn-sm">Delete</button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include APP_ROOT . '/includes/footer.php'; ?>
