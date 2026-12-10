<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';
require_login();

$u = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $first = trim((string) ($_POST['firstName'] ?? $u['firstName']));
    $last  = trim((string) ($_POST['lastName'] ?? $u['lastName']));
    if ($first !== '') {
        db()->prepare('UPDATE users SET firstName = ?, lastName = ? WHERE id = ?')->execute([$first, $last, (int) $u['id']]);
        flash('success', 'Profile updated.');
        redirect('profile.php');
    }
}

$PAGE_TITLE = 'My Profile';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page" style="max-width:700px">
  <h1>My Profile</h1>
  <div class="vm-card" style="padding:24px;margin-bottom:20px">
    <form method="post">
      <?= csrf_field() ?>
      <div class="vm-form-grid">
        <div class="vm-field"><label>First Name</label><input type="text" name="firstName" value="<?= e($u['firstName']) ?>" required></div>
        <div class="vm-field"><label>Last Name</label><input type="text" name="lastName" value="<?= e($u['lastName']) ?>"></div>
      </div>
      <div class="vm-field"><label>Email</label><input type="email" value="<?= e($u['email']) ?>" disabled></div>
      <button type="submit" class="vm-btn vm-btn-primary">Save Profile</button>
    </form>
  </div>

  <div class="vm-card" style="padding:24px">
    <h3>Saved Addresses (<?= count($u['addresses_arr']) ?>)</h3>
    <?php if (!$u['addresses_arr']): ?>
      <p class="vm-muted">No saved addresses yet. Add one during checkout.</p>
    <?php else: foreach ($u['addresses_arr'] as $a): ?>
      <div style="padding:10px 0;border-bottom:1px solid var(--border)">
        <strong><?= e($a['fullName'] ?? '') ?></strong> (<?= e($a['phone'] ?? '') ?>)<br>
        <span class="vm-muted"><?= e(($a['street'] ?? '') . ', ' . ($a['city'] ?? '') . ', ' . ($a['state'] ?? '') . ' ' . ($a['postalCode'] ?? '')) ?></span>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>

