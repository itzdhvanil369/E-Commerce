<?php
/**
 * E-Commerce Platform - Clean Core Functions (ecommerce-app-main architecture)
 */

function db(): PDO {
    return $GLOBALS['PDO'];
}

function url(string $path = ''): string {
    $base = $GLOBALS['BASE'] ?? '';
    return $base . ltrim($path, '/');
}

function e(?string $str): string {
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

function format_price(float|int|string $amount): string {
    return 'â‚¹' . number_format((float) $amount, 2);
}

function img_src(?string $path): string {
    $p = trim((string) $path);
    if ($p === '') return url('assets/img/favicon.svg');
    if (preg_match('~^https?://~i', $p)) return $p;
    return url(ltrim($p, '/'));
}

/* ============================== SETTINGS ================================== */
function get_setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
            foreach ($rows as $r) {
                $cache[$r['setting_key']] = (string) $r['setting_value'];
            }
        } catch (Throwable $ex) {}
    }
    return $cache[$key] ?? $default;
}

/* ============================== FLASH & CSRF ============================== */
function flash(string $type, string $message): void {
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array {
    $f = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), (string) $sent)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

/* ============================== AUTH & USER =============================== */
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $cached = null;
    if ($cached !== null) return $cached;
    $stmt = db()->prepare('SELECT id, firstName, lastName, email, role, addresses, createdAt FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $u = $stmt->fetch();
    if (!$u) {
        unset($_SESSION['user_id']);
        return null;
    }
    $u['name'] = trim($u['firstName'] . ' ' . ($u['lastName'] ?? ''));
    $u['addresses_arr'] = json_decode((string) $u['addresses'], true) ?: [];
    $cached = $u;
    return $cached;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function require_login(): void {
    if (!is_logged_in()) {
        flash('info', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
}

function require_admin(): void {
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') {
        flash('error', 'Administrator access required.');
        redirect('index.php');
    }
}

/* ============================== CATEGORIES ================================ */
function get_categories(): array {
    return db()->query(
        'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
         FROM categories c ORDER BY c.name ASC'
    )->fetchAll();
}

/* ============================== PRODUCTS ================================== */
function get_product(int $id): ?array {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/* ============================== CART (Session + DB) ======================= */
function get_cart_items(?int $userId = null): array {
    if ($userId) {
        $stmt = db()->prepare(
            'SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.title, p.price, p.thumbnail, p.stock
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.user_id = ?
             ORDER BY ci.id DESC'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
    } else {
        $sessionCart = $_SESSION['guest_cart'] ?? [];
        $rows = [];
        foreach ($sessionCart as $pid => $qty) {
            $p = get_product((int) $pid);
            if ($p) {
                $rows[] = [
                    'cart_item_id' => (int) $pid,
                    'quantity'     => (int) $qty,
                    'product_id'   => (int) $p['id'],
                    'title'        => $p['title'],
                    'price'        => $p['price'],
                    'thumbnail'    => $p['thumbnail'],
                    'stock'        => $p['stock'],
                ];
            }
        }
    }

    foreach ($rows as &$r) {
        $r['unit_price']   = (float) $r['price'];
        $r['line_total']   = round($r['unit_price'] * (int) $r['quantity'], 2);
        $r['is_available'] = (int) $r['stock'] >= (int) $r['quantity'];
    }
    return $rows;
}

function cart_count(?int $userId = null): int {
    if ($userId) {
        $stmt = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }
    return array_sum($_SESSION['guest_cart'] ?? []);
}

function add_to_cart(int $productId, int $qty = 1, ?int $userId = null): array {
    $qty = max(1, $qty);
    $p = get_product($productId);
    if (!$p) return ['ok' => false, 'error' => 'Product not found.'];
    if ((int) $p['stock'] < 1) return ['ok' => false, 'error' => 'This item is out of stock.'];

    if ($userId) {
        $stmt = db()->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
        $stmt->execute([$userId, $productId]);
        $existing = $stmt->fetch();
        $newQty = min((int) $p['stock'], ($existing ? (int) $existing['quantity'] : 0) + $qty);
        if ($existing) {
            db()->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, (int) $existing['id']]);
        } else {
            db()->prepare('INSERT INTO cart_items (quantity, product_id, user_id) VALUES (?, ?, ?)')->execute([$newQty, $productId, $userId]);
        }
    } else {
        $cur = (int) ($_SESSION['guest_cart'][$productId] ?? 0);
        $_SESSION['guest_cart'][$productId] = min((int) $p['stock'], $cur + $qty);
    }
    return ['ok' => true, 'count' => cart_count($userId)];
}

function update_cart_qty(int $productId, int $qty, ?int $userId = null): array {
    $p = get_product($productId);
    if (!$p) return ['ok' => false, 'error' => 'Product not found.'];
    if ($qty <= 0) {
        return remove_from_cart($productId, $userId);
    }
    $qty = min((int) $p['stock'], $qty);
    if ($userId) {
        db()->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?')->execute([$qty, $userId, $productId]);
    } else {
        $_SESSION['guest_cart'][$productId] = $qty;
    }
    return ['ok' => true, 'count' => cart_count($userId)];
}

function remove_from_cart(int $productId, ?int $userId = null): array {
    if ($userId) {
        db()->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?')->execute([$userId, $productId]);
    } else {
        unset($_SESSION['guest_cart'][$productId]);
    }
    return ['ok' => true, 'count' => cart_count($userId)];
}

function merge_guest_cart_to_user(int $userId): void {
    $guest = $_SESSION['guest_cart'] ?? [];
    foreach ($guest as $pid => $qty) {
        add_to_cart((int) $pid, (int) $qty, $userId);
    }
    unset($_SESSION['guest_cart']);
}

/* ============================== PROMO & SUMMARY =========================== */
function validate_promo_code(string $rawCode, float $subtotal): array {
    $code = strtoupper(trim($rawCode));
    if ($code === '') return ['ok' => false, 'error' => 'Please enter a promo code.'];
    $stmt = db()->prepare('SELECT * FROM promo_codes WHERE UPPER(promocode) = ? LIMIT 1');
    $stmt->execute([$code]);
    $promo = $stmt->fetch();
    if (!$promo || !(int) $promo['is_active']) {
        return ['ok' => false, 'error' => 'Invalid or inactive promo code.'];
    }
    $val = (float) $promo['discount_value'];
    if ($promo['discount_type'] === 'percent') {
        $discount = round($subtotal * ($val / 100), 2);
        $label = rtrim(rtrim(number_format($val, 2), '0'), '.') . '% OFF';
    } else {
        $discount = min($subtotal, round($val, 2));
        $label = format_price($val) . ' OFF';
    }
    return ['ok' => true, 'code' => $promo['promocode'], 'discount' => $discount, 'label' => $label];
}

function get_cart_summary(?int $userId = null): array {
    $items = get_cart_items($userId);
    $subtotal = 0.0;
    $count = 0;
    $allAvailable = true;
    foreach ($items as $it) {
        $count += (int) $it['quantity'];
        $subtotal += (float) $it['line_total'];
        if (!$it['is_available']) $allAvailable = false;
    }
    $discount = 0.0;
    $promoCode = null;
    $promoLabel = null;
    $sessionCode = trim((string) ($_SESSION['promo_code'] ?? ''));
    if ($sessionCode !== '' && $subtotal > 0) {
        $res = validate_promo_code($sessionCode, $subtotal);
        if ($res['ok']) {
            $discount   = (float) $res['discount'];
            $promoCode  = $res['code'];
            $promoLabel = $res['label'];
        } else {
            unset($_SESSION['promo_code']);
        }
    }
    $total = max(0.0, round($subtotal - $discount, 2));
    return [
        'items'         => $items,
        'count'         => $count,
        'subtotal'      => $subtotal,
        'discount'      => $discount,
        'promo_code'    => $promoCode,
        'promo_label'   => $promoLabel,
        'total'         => $total,
        'all_available' => $allAvailable && $count > 0,
    ];
}

/* ============================== ORDERS & STRIPE =========================== */
function create_order(int $userId, array $address, string $paymentMethod): array {
    $summary = get_cart_summary($userId);
    if (!$summary['items']) return ['ok' => false, 'error' => 'Your cart is empty.'];
    if (!$summary['all_available']) return ['ok' => false, 'error' => 'Some items exceed available stock.'];

    $method = $paymentMethod === 'cash' ? 'cash' : 'card';
    $db = db();
    $db->beginTransaction();
    try {
        $stmt = $db->prepare(
            'INSERT INTO orders (totalAmount, discount, promoCode, totalItems, user_id, selectedAddress, orderStatus, paymentMethod, paymentStatus)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $summary['total'],
            $summary['discount'],
            $summary['promo_code'],
            $summary['count'],
            $userId,
            json_encode($address),
            $method === 'cash' ? 'confirmed' : 'pending',
            $method,
            'pending',
        ]);
        $orderId = (int) $db->lastInsertId();

        $stmtItem = $db->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, title, description, thumbnail, price, product_snapshot)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($summary['items'] as $it) {
            $prod = get_product((int) $it['product_id']);
            if (!$prod || (int) $prod['stock'] < (int) $it['quantity']) {
                throw new RuntimeException('Insufficient stock for ' . $it['title']);
            }
            $stmtItem->execute([
                $orderId,
                (int) $it['product_id'],
                (int) $it['quantity'],
                $it['title'],
                $prod['description'],
                $it['thumbnail'],
                $it['unit_price'],
                json_encode($prod),
            ]);
            // Decrement stock on COD immediately; for card, decrement on payment confirmation
            if ($method === 'cash') {
                $db->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?')
                   ->execute([(int) $it['quantity'], (int) $it['product_id']]);
            }
        }

        if ($method === 'cash') {
            $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$userId]);
            unset($_SESSION['promo_code']);
        }

        $db->commit();
        return ['ok' => true, 'order_id' => $orderId, 'total' => $summary['total'], 'method' => $method];
    } catch (Throwable $ex) {
        if ($db->inTransaction()) $db->rollBack();
        return ['ok' => false, 'error' => $ex->getMessage()];
    }
}

function mark_order_paid(int $orderId, int $userId): array {
    $db = db();
    $stmt = $db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();
    if (!$order) return ['ok' => false, 'error' => 'Order not found.'];
    if ($order['paymentStatus'] === 'received') return ['ok' => true];

    $db->beginTransaction();
    try {
        $items = $db->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        foreach ($items->fetchAll() as $it) {
            $db->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?')
               ->execute([(int) $it['quantity'], (int) $it['product_id']]);
        }
        $db->prepare('UPDATE orders SET paymentStatus = "received", orderStatus = "confirmed" WHERE id = ?')
           ->execute([$orderId]);
        $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$userId]);
        unset($_SESSION['promo_code']);
        $db->commit();
        return ['ok' => true];
    } catch (Throwable $ex) {
        if ($db->inTransaction()) $db->rollBack();
        return ['ok' => false, 'error' => $ex->getMessage()];
    }
}

function create_stripe_checkout_session(array $order, string $successUrl, string $cancelUrl): array {
    $secretKey = trim(get_setting('stripe_secret_key', ''));
    if ($secretKey === '' || !function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'Stripe API key not configured.'];
    }
    $amountPaise = max(50, (int) round(((float) $order['totalAmount']) * 100));
    $fields = [
        'mode' => 'payment',
        'success_url' => $successUrl,
        'cancel_url'  => $cancelUrl,
        'client_reference_id' => (string) $order['id'],
        'line_items[0][price_data][currency]' => 'inr',
        'line_items[0][price_data][product_data][name]' => 'E-Commerce Platform Order #' . $order['id'],
        'line_items[0][price_data][unit_amount]' => (string) $amountPaise,
        'line_items[0][quantity]' => '1',
    ];
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($fields),
        CURLOPT_USERPWD        => $secretKey . ':',
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string) $resp, true);
    if ($code >= 200 && $code < 300 && !empty($data['url'])) {
        return ['ok' => true, 'url' => $data['url']];
    }
    return ['ok' => false, 'error' => $data['error']['message'] ?? 'Stripe session failed.'];
}

function upload_product_image(array $file): ?string {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_MIMES, true)) return null;
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        default      => 'jpg',
    };
    $name = 'prod_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return UPLOAD_URL . $name;
    }
    return null;
}
