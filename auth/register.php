<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';

if (is_logged_in()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $first = trim((string) ($_POST['firstName'] ?? ''));
    $last  = trim((string) ($_POST['lastName'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $pass  = (string) ($_POST['password'] ?? '');

    if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        $error = 'Please enter your first name, a valid email, and a password (min 6 chars).';
    } else {
        $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            db()->prepare('INSERT INTO users (firstName, lastName, email, password, role, addresses) VALUES (?, ?, ?, ?, "user", "[]")')
               ->execute([$first, $last, $email, $hash]);
            $newId = (int) db()->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newId;
            merge_guest_cart_to_user($newId);
            flash('success', 'Account created! Welcome to E-Commerce Platform.');
            redirect('index.php');
        }
    }
}

$PAGE_TITLE = 'Register';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page" style="max-width:480px">
  <div class="vm-card" style="padding:32px">
    <h1 style="margin-top:0">Create Account</h1>
    <p class="vm-muted">Join E-Commerce Platform to collect rare finds.</p>
    <?php if ($error): ?><div class="vm-alert vm-alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="vm-form-grid">
        <div class="vm-field"><label>First Name</label><input type="text" name="firstName" required></div>
        <div class="vm-field"><label>Last Name</label><input type="text" name="lastName"></div>
      </div>
      <div class="vm-field"><label>Email</label><input type="email" name="email" required></div>
      <div class="vm-field"><label>Password</label><input type="password" name="password" minlength="6" required></div>
      <button type="submit" class="vm-btn vm-btn-primary vm-btn-block">Create Account</button>
    </form>

    <p style="margin-top:16px;text-align:center" class="vm-muted">
      Already have an account? <a href="<?= e(url('auth/login.php')) ?>" class="vm-link">Sign in</a>
    </p>
  </div>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
