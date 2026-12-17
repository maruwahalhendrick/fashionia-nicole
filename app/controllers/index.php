<?php
declare(strict_types=1);

$user = current_user();

$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search = trim((string) ($_GET['search'] ?? ''));
$today = date('Y-m-d');

$categories = [];
$catRes = mysqli_query($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
while ($catRes && ($row = mysqli_fetch_assoc($catRes))) {
    $categories[] = $row;
}

$sql = 'SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE 1=1';
$types = '';
$params = [];

if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $types .= 'i';
    $params[] = $categoryId;
}
if ($search !== '') {
    $sql .= ' AND (p.product_name LIKE ? OR p.description LIKE ?)';
    $types .= 'ss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY c.category_id ASC, p.product_id DESC';

$products = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$prodRes = mysqli_stmt_get_result($stmt);
while ($prodRes && ($row = mysqli_fetch_assoc($prodRes))) {
    $products[] = $row;
}
mysqli_stmt_close($stmt);

$promotions = get_active_promotions($conn);
$products = decorate_products_with_pricing($products, $promotions);

$sections = [];
$sectionIndex = [];
foreach ($products as $product) {
    $cid = (int) ($product['category_id'] ?? 0);
    if (!isset($sectionIndex[$cid])) {
        $sectionIndex[$cid] = count($sections);
        $sections[] = [
            'category_id' => $cid,
            'category_name' => (string) ($product['category_name'] ?? ''),
            'products' => [],
        ];
    }
    $sections[$sectionIndex[$cid]]['products'][] = $product;
}

return [
    'categories' => $categories,
    'products' => $products,
    'sections' => $sections,
    'promotions' => $promotions,
    'cart_count' => get_cart_count($conn, $user ? (int) $user['user_id'] : null),
    'filters' => [
        'category' => $categoryId,
        'search' => $search,
    ],
    'flashes' => get_flashes(),
];
