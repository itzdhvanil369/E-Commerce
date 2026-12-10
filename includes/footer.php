<?php
$siteName = get_setting('site_name', 'E-Commerce Platform');
$cats     = get_categories();
$u        = current_user();
$jsVer    = @filemtime(APP_ROOT . '/assets/js/main.js') ?: time();
?>
<section class="vm-newsletter">
  <div class="vm-container">
    <span class="vm-nl-kicker">NEWSLETTER</span>
    <h2>Sign up for rare collectible drops &amp; promo codes</h2>
    <p>Join our collector list for early access and exclusive discounts.</p>
    <form class="vm-nl-form" onsubmit="event.preventDefault(); const i=this.querySelector('input'); if(i.value.trim()){ showToast('Subscribed! Use promo code VAULT10 for 10% off.'); i.value=''; }">
      <input type="email" placeholder="Email Address" required>
      <button type="submit" class="vm-btn vm-btn-primary">Subscribe</button>
    </form>
  </div>
</section>

<footer class="vm-footer">
  <div class="vm-container vm-footer-grid">
    <div>
      <h4>About <?= e($siteName) ?></h4>
      <p class="vm-muted"><?= e(get_setting('tagline', 'Curated Collectibles & Vintage Goods')) ?>. Authentic, rare, and investment-grade collectibles delivered safely.</p>
    </div>
    <div>
      <h4>Categories</h4>
      <?php foreach (array_slice($cats, 0, 5) as $c): ?>
        <a href="<?= e(url('products.php?category=' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4>Pages</h4>
      <a href="<?= e(url('index.php')) ?>">Home</a>
      <a href="<?= e(url('products.php')) ?>">Shop All</a>
      <a href="<?= e(url('page.php?p=about')) ?>">About Us</a>
      <a href="<?= e(url('page.php?p=privacy')) ?>">Privacy Policy</a>
      <a href="<?= e(url('page.php?p=terms')) ?>">Terms &amp; Conditions</a>
      <a href="<?= e(url('page.php?p=returns')) ?>">Returns Policy</a>
    </div>
    <div>
      <h4>Account</h4>
      <?php if ($u): ?>
        <a href="<?= e(url('profile.php')) ?>">My Profile</a>
        <a href="<?= e(url('orders.php')) ?>">My Orders</a>
        <a href="<?= e(url('cart.php')) ?>">Shopping Cart</a>
        <?php if ($u['role'] === 'admin'): ?><a href="<?= e(url('admin/dashboard.php')) ?>">Admin Dashboard</a><?php endif; ?>
      <?php else: ?>
        <a href="<?= e(url('auth/login.php')) ?>">Sign In</a>
        <a href="<?= e(url('auth/register.php')) ?>">Create Account</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="vm-footer-bottom">
    <div class="vm-container">Â© <?= date('Y') ?> <?= e($siteName) ?> Â· PHP &amp; MySQL E-Commerce</div>
  </div>
</footer>

<!-- Slide-out Cart Drawer -->
<div class="vm-drawer-overlay" id="cartOverlay"></div>
<aside class="vm-drawer" id="cartDrawer" aria-hidden="true">
  <div class="vm-drawer-head">
    <h3>Shopping Cart</h3>
    <button type="button" id="closeCartBtn" aria-label="Close">&times;</button>
  </div>
  <div class="vm-drawer-body" id="cartDrawerBody">
    <p class="vm-muted" style="text-align:center;padding:30px">Loading cart...</p>
  </div>
</aside>

<div class="vm-toast-wrap" id="toastWrap"></div>

<script>
window.VM = {
  base: <?= json_encode($GLOBALS['BASE'] ?? '') ?>,
  csrf: <?= json_encode(csrf_token()) ?>,
  loggedIn: <?= $u ? 'true' : 'false' ?>
};
</script>
<script src="<?= e(url('assets/js/main.js')) ?>?v=<?= $jsVer ?>"></script>
</body>
</html>
