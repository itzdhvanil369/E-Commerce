<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');
$u   = current_user();
$uid = $u ? (int) $u['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sum = get_cart_summary($uid);
    echo json_encode(['ok' => true, 'summary' => $sum]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

verify_csrf();
$action    = $_POST['action'] ?? '';
$productId = (int) ($_POST['product_id'] ?? 0);
$qty       = (int) ($_POST['qty'] ?? 1);

$res = match ($action) {
    'add'    => add_to_cart($productId, $qty, $uid),
    'update' => update_cart_qty($productId, $qty, $uid),
    'remove' => remove_from_cart($productId, $uid),
    'clear'  => (function () use ($uid) {
        if ($uid) db()->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$uid]);
        else unset($_SESSION['guest_cart']);
        return ['ok' => true, 'count' => 0];
    })(),
    default  => ['ok' => false, 'error' => 'Unknown action.'],
};

$sum = get_cart_summary($uid);
$res['summary'] = $sum;
$res['count']   = $sum['count'];
echo json_encode($res);
