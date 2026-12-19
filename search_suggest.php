<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$q = trim((string) ($_GET['q'] ?? ''));
if ($q === '') {
    echo json_encode(['items' => []]);
    exit();
}

$like = '%' . $q . '%';
$sql = 'SELECT p.product_id, p.product_name, p.price, p.image, p.stock, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_name LIKE ? OR p.description LIKE ? OR c.category_name LIKE ?
        ORDER BY CASE WHEN p.product_name LIKE ? THEN 0 ELSE 1 END, p.product_id DESC
        LIMIT 8';

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['items' => []]);
    exit();
}

$prefixLike = $q . '%';
mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $like, $prefixLike);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$items = [];
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $items[] = [
        'product_id' => (int) $row['product_id'],
        'product_name' => (string) $row['product_name'],
        'category_name' => (string) ($row['category_name'] ?? ''),
        'price_formatted' => format_rupiah($row['price']),
        'image' => basename(product_image_url($row['image'] ?? '', false)),
        'stock' => (int) $row['stock'],
    ];
}
mysqli_stmt_close($stmt);

echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
