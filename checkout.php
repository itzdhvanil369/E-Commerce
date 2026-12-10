<?php
$BASE = '';
require_once __DIR__ . '/config/config.php';
require_login();

$u         = current_user();
$uid       = (int) $u['id'];
$addresses = $u['addresses_arr'];
$summary   = get_cart_summary($uid);

if (!$summary['items']) {
    flash('info', 'Your cart is empty.');
    redirect('cart.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $payMethod = ($_POST['paymentMethod'] ?? 'card') === 'cash' ? 'cash' : 'card';
    $addrIdx   = $_POST['selected_address_idx'] ?? 'new';

    if ($addrIdx !== 'new' && isset($addresses[(int) $addrIdx])) {
        $chosenAddress = $addresses[(int) $addrIdx];
    } else {
        $chosenAddress = [
            'fullName'   => trim((string) ($_POST['fullName'] ?? $u['name'])),
            'phone'      => trim((string) ($_POST['phone'] ?? '')),
            'street'     => trim((string) ($_POST['street'] ?? '')),
            'city'       => trim((string) ($_POST['city'] ?? '')),
            'state'      => trim((string) ($_POST['state'] ?? '')),
            'postalCode' => trim((string) ($_POST['postalCode'] ?? '')),
            'country'    => trim((string) ($_POST['country'] ?? 'India')),
        ];
        if ($chosenAddress['street'] === '' || $chosenAddress['city'] === '' || $chosenAddress['phone'] === '') {
            $error = 'Please fill in phone, street address, and city.';
        } else {
            $addresses[] = $chosenAddress;
            db()->prepare('UPDATE users SET addresses = ? WHERE id = ?')->execute([json_encode($addresses), $uid]);
        }
    }

    if (!$error) {
        $res = create_order($uid, $chosenAddress, $payMethod);
        if ($res['ok']) {
            $orderId = (int) $res['order_id'];
            if ($payMethod === 'cash') {
                redirect('order-success.php?id=' . $orderId);
            }
            // Card payment: use Stripe Checkout if secret key is configured, else simulate instant card confirmation
            $hasStripe = trim(get_setting('stripe_secret_key', '')) !== '';
            if ($hasStripe) {
                $stmtO = db()->prepare('SELECT * FROM orders WHERE id = ?');
                $stmtO->execute([$orderId]);
                $orderRow = $stmtO->fetch();
                $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $dir      = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
                $baseUrl  = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
                $stripe   = create_stripe_checkout_session(
                    $orderRow,
                    $baseUrl . '/order-success.php?id=' . $orderId . '&stripe=1',
                    $baseUrl . '/order-cancel.php?id=' . $orderId
                );
                if ($stripe['ok']) {
                    header('Location: ' . $stripe['url']);
                    exit;
                }
                $error = $stripe['error'];
            } else {
                mark_order_paid($orderId, $uid);
                redirect('order-success.php?id=' . $orderId);
            }
        } else {
            $error = $res['error'] ?? 'Could not place order.';
        }
    }
}

$PAGE_TITLE = 'Checkout';
include APP_ROOT . '/includes/header.php';
?>

<div class="vm-container vm-page">
  <h1>Checkout</h1>
  <?php if ($error): ?><div class="vm-alert vm-alert-error"><?= e($error) ?></div><?php endif; ?>

  <form method="post" class="vm-checkout-grid">
    <?= csrf_field() ?>
    <div style="display:flex;flex-direction:column;gap:20px">
      <div class="vm-card" style="padding:20px">
        <h3>1. Delivery Address</h3>
        <?php foreach ($addresses as $idx => $a): ?>
          <label class="vm-radio-card">
            <input type="radio" name="selected_address_idx" value="<?= (int) $idx ?>" <?= $idx === 0 ? 'checked' : '' ?> onchange="document.getElementById('newAddrBox').style.display='none'">
            <div>
              <strong><?= e($a['fullName'] ?? $u['name']) ?></strong> (<?= e($a['phone'] ?? '') ?>)
              <div class="vm-muted"><?= e(($a['street'] ?? '') . ', ' . ($a['city'] ?? '') . ', ' . ($a['state'] ?? '') . ' ' . ($a['postalCode'] ?? '')) ?></div>
            </div>
          </label>
        <?php endforeach; ?>

        <label class="vm-radio-card">
          <input type="radio" name="selected_address_idx" value="new" <?= empty($addresses) ? 'checked' : '' ?> onchange="document.getElementById('newAddrBox').style.display='block'">
          <strong>+ Use a new address</strong>
        </label>

        <div id="newAddrBox" style="display:<?= empty($addresses) ? 'block' : 'none' ?>;margin-top:14px">
          <div class="vm-form-grid">
            <div class="vm-field"><label>Full Name</label><input type="text" name="fullName" value="<?= e($u['name']) ?>"></div>
            <div class="vm-field"><label>Phone</label><input type="text" name="phone" placeholder="+91 98765 43210"></div>
          </div>
          <div class="vm-field"><label>Street Address</label><input type="text" name="street" placeholder="House no, Street, Area"></div>
          <div class="vm-form-grid">
            <div class="vm-field"><label>City</label><input type="text" name="city"></div>
            <div class="vm-field"><label>State</label><input type="text" name="state"></div>
            <div class="vm-field"><label>Postal Code</label><input type="text" name="postalCode"></div>
          </div>
        </div>
      </div>

      <div class="vm-card" style="padding:20px">
        <h3>2. Payment Method</h3>
        <label class="vm-radio-card">
          <input type="radio" name="paymentMethod" value="card" checked>
          <div>
            <strong>Card Payment (Stripe)</strong>
            <div class="vm-muted">Pay securely by credit/debit card via Stripe Checkout.</div>
          </div>
        </label>
        <label class="vm-radio-card">
          <input type="radio" name="paymentMethod" value="cash">
          <div>
            <strong>Cash on Delivery (COD)</strong>
            <div class="vm-muted">Pay in cash upon delivery.</div>
          </div>
        </label>
      </div>
    </div>

    <div class="vm-card vm-summary-card">
      <h3>Order Summary (<?= (int) $summary['count'] ?>)</h3>
      <?php foreach ($summary['items'] as $it): ?>
        <div class="vm-sum-row" style="font-size:14px">
          <span><?= (int) $it['quantity'] ?> &times; <?= e($it['title']) ?></span>
          <strong><?= e(format_price($it['line_total'])) ?></strong>
        </div>
      <?php endforeach; ?>

      <div style="border-top:1px dashed var(--border);margin:12px 0;padding-top:12px">
        <label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px">Promo Code</label>
        <div style="display:flex;gap:8px">
          <input type="text" id="promoInput" value="<?= e($summary['promo_code'] ?? '') ?>" placeholder="VAULT10" style="flex:1;padding:8px 10px;border:1px solid var(--border);border-radius:8px;text-transform:uppercase">
          <?php if ($summary['promo_code']): ?>
            <button type="button" class="vm-btn vm-btn-danger vm-btn-sm" onclick="removePromo()">Remove</button>
          <?php else: ?>
            <button type="button" class="vm-btn vm-btn-primary vm-btn-sm" onclick="applyPromo()">Apply</button>
          <?php endif; ?>
        </div>
        <div id="promoMsg" style="font-size:12px;margin-top:6px"></div>
      </div>

      <div class="vm-sum-row"><span>Subtotal</span><strong><?= e(format_price($summary['subtotal'])) ?></strong></div>
      <?php if ($summary['discount'] > 0): ?>
        <div class="vm-sum-row"><span>Discount (<?= e($summary['promo_code']) ?>)</span><strong class="vm-text-ok">-<?= e(format_price($summary['discount'])) ?></strong></div>
      <?php endif; ?>
      <div class="vm-sum-row vm-sum-total"><span>Total</span><strong><?= e(format_price($summary['total'])) ?></strong></div>

      <button type="submit" class="vm-btn vm-btn-primary vm-btn-block">Place Order</button>
    </div>
  </form>
</div>

<?php include APP_ROOT . '/includes/footer.php'; ?>
