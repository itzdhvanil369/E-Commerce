<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}
verify_csrf();

$action = $_POST['action'] ?? 'apply';
$u      = current_user();
$uid    = $u ? (int) $u['id'] : null;

if ($action === 'remove') {
    unset($_SESSION['promo_code']);
    $sum = get_cart_summary($uid);
    echo json_encode(['ok' => true, 'message' => 'Promo code removed.', 'summary' => $sum]);
    exit;
}

$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
$raw  = get_cart_summary($uid);
$res  = validate_promo_code($code, (float) $raw['subtotal']);
if (!$res['ok']) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $res['error']]);
    exit;
}
$_SESSION['promo_code'] = $res['code'];
$sum = get_cart_summary($uid);
echo json_encode(['ok' => true, 'message' => $res['code'] . ' applied (' . $res['label'] . ')!', 'summary' => $sum]);
