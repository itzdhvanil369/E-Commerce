<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';

if (is_logged_in()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $pass  = (string) ($_POST['password'] ?? '');

    if ($email === '' || $pass === '') {
        $error = 'Email and password are required.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            merge_guest_cart_to_user((int) $user['id']);
            flash('success', 'Welcome back, ' . $user['firstName'] . '!');
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$PAGE_TITLE = 'Login';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page" style="max-width:460px">
  <div class="vm-card" style="padding:32px">
    <h1 style="margin-top:0">Sign In</h1>
    <p class="vm-muted">Access your E-Commerce Platform account.</p>
    <?php if ($error): ?><div class="vm-alert vm-alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="vm-field">
        <label>Email</label>
        <input type="email" name="email" required placeholder="you@example.com">
      </div>
      <div class="vm-field">
        <label>Password</label>
        <input type="password" name="password" required placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
      </div>
      <button type="submit" class="vm-btn vm-btn-primary vm-btn-block">Sign In</button>
    </form>

    <p style="margin-top:16px;text-align:center" class="vm-muted">
      New here? <a href="<?= e(url('auth/register.php')) ?>" class="vm-link">Create an account</a>
    </p>
    <div style="margin-top:14px;padding:10px;border-radius:8px;background:var(--bg);font-size:12px" class="vm-muted">
      <strong>Demo Accounts (password: <code>password</code>):</strong><br>
      Admin: <code>admin@vaultmarket.com</code><br>
      User: <code>user@vaultmarket.com</code>
    </div>
  </div>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
