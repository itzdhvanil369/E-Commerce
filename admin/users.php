<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $uid  = (int) ($_POST['user_id'] ?? 0);
    $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    if ($uid !== (int) current_user()['id']) {
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $uid]);
        flash('success', 'User role updated.');
    }
    redirect('admin/users.php');
}

$users = db()->query('SELECT id, firstName, lastName, email, role, createdAt FROM users ORDER BY createdAt DESC')->fetchAll();
$PAGE_TITLE = 'Manage Users';
include APP_ROOT . '/includes/header.php';
?>
<div class="vm-container vm-page">
  <h1>Manage Users</h1>
  <?php include __DIR__ . '/_nav.php'; ?>

  <div class="vm-card" style="padding:20px">
    <div class="vm-table-wrap">
      <table class="vm-table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($users as $usr): ?>
            <tr>
              <td><strong><?= e(trim($usr['firstName'] . ' ' . $usr['lastName'])) ?></strong></td>
              <td><?= e($usr['email']) ?></td>
              <td><span class="vm-pill"><?= e(ucfirst($usr['role'])) ?></span></td>
              <td><?= e(date('d M Y', strtotime($usr['createdAt']))) ?></td>
              <td>
                <?php if ((int) $usr['id'] !== (int) current_user()['id']): ?>
                  <form method="post" style="display:flex;gap:6px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $usr['id'] ?>">
                    <select name="role" style="padding:4px">
                      <option value="user" <?= $usr['role'] === 'user' ? 'selected' : '' ?>>User</option>
                      <option value="admin" <?= $usr['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <button type="submit" class="vm-btn vm-btn-outline vm-btn-sm">Save</button>
                  </form>
                <?php else: ?>
                  <span class="vm-muted">Current Admin</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include APP_ROOT . '/includes/footer.php'; ?>
