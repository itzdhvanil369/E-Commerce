<?php
$BASE = '../';
require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');
$q = trim((string) ($_GET['q'] ?? ''));
if ($q === '') {
    echo json_encode(['ok' => true, 'items' => []]);
    exit;
}

$stmt = db()->prepare(
    'SELECT p.id, p.title, p.price, p.thumbnail, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.title LIKE ? OR p.description LIKE ?
     ORDER BY p.id DESC LIMIT 8'
);
$like = '%' . $q . '%';
$stmt->execute([$like, $like]);
$items = $stmt->fetchAll();
foreach ($items as &$it) {
    $it['price_f'] = format_price($it['price']);
    $it['img']     = img_src($it['thumbnail']);
    $it['url']     = url('product.php?id=' . (int) $it['id']);
}
echo json_encode(['ok' => true, 'items' => $items]);
