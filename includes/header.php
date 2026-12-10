<?php
$u         = current_user();
$siteName  = get_setting('site_name', 'E-Commerce Platform');
$PAGE_TITLE = $PAGE_TITLE ?? $siteName;
$cartN     = cart_count($u ? (int) $u['id'] : null);
$flashes   = get_flashes();
$cssVer    = @filemtime(APP_ROOT . '/assets/css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($PAGE_TITLE) ?> Â· <?= e($siteName) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
  <script>try{if(localStorage.getItem('vm_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= $cssVer ?>">
</head>
<body>
<header class="vm-header">
  <div class="vm-container vm-header-inner">
    <nav class="vm-nav-left" aria-label="Primary">
      <a href="<?= e(url('index.php')) ?>">Home</a>
      <a href="<?= e(url('products.php')) ?>">Shop</a>
      <a href="<?= e(url('page.php?p=about')) ?>">About</a>
      <?php if ($u && $u['role'] === 'admin'): ?>
        <a href="<?= e(url('admin/dashboard.php')) ?>" class="vm-admin-pill">Admin Panel</a>
      <?php endif; ?>
    </nav>

    <a href="<?= e(url('index.php')) ?>" class="vm-logo"><?= e(strtoupper($siteName)) ?></a>

    <div class="vm-nav-right">
      <button type="button" class="vm-icon-btn" id="openSearchBtn" title="Search" aria-label="Search">ðŸ”</button>
      <button type="button" class="vm-icon-btn" data-theme-toggle title="Toggle Dark/Light Mode" aria-label="Toggle Dark/Light Mode">ðŸŒ™</button>
      <button type="button" class="vm-icon-btn vm-cart-btn" id="openCartBtn" title="Cart" aria-label="Cart">
        ðŸ›’ <span class="vm-badge" id="navCartCount"><?= (int) $cartN ?></span>
      </button>
      <?php if ($u): ?>
        <div class="vm-user-menu">
          <a href="<?= e(url('orders.php')) ?>" class="vm-link-sm">Orders</a>
          <a href="<?= e(url('profile.php')) ?>" class="vm-link-sm"><?= e($u['firstName']) ?></a>
          <a href="<?= e(url('auth/logout.php')) ?>" class="vm-btn vm-btn-outline-light vm-btn-sm">Logout</a>
        </div>
      <?php else: ?>
        <a href="<?= e(url('auth/login.php')) ?>" class="vm-btn vm-btn-primary vm-btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php if ($flashes): ?>
  <div class="vm-container" style="margin-top:16px">
    <?php foreach ($flashes as $f): ?>
      <div class="vm-alert vm-alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Search Overlay -->
<div class="vm-search-modal" id="searchModal" hidden>
  <div class="vm-search-box">
    <div class="vm-search-top">
      <input type="text" id="liveSearchInput" placeholder="Search collectibles, coins, watches, cards..." autocomplete="off">
      <button type="button" id="closeSearchBtn" aria-label="Close search">&times;</button>
    </div>
    <div class="vm-search-results" id="liveSearchResults"></div>
  </div>
</div>
