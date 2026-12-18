<?php
declare(strict_types=1);

$user = current_user();

$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search = trim((string) ($_GET['search'] ?? ''));
$allowedSorts = ['newest', 'price_asc', 'price_desc', 'best_seller'];
$sort = (string) ($_GET['sort'] ?? '');
if (!in_array($sort, $allowedSorts, true)) {
    $sort = '';
}
$minPrice = null;
if (isset($_GET['min_price']) && $_GET['min_price'] !== '' && is_numeric($_GET['min_price']) && (float) $_GET['min_price'] >= 0) {
    $minPrice = (float) $_GET['min_price'];
}
$maxPrice = null;
if (isset($_GET['max_price']) && $_GET['max_price'] !== '' && is_numeric($_GET['max_price']) && (float) $_GET['max_price'] >= 0) {
    $maxPrice = (float) $_GET['max_price'];
}
$today = date('Y-m-d');

$categories = [];
$catRes = mysqli_query($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
while ($catRes && ($row = mysqli_fetch_assoc($catRes))) {
    $categories[] = $row;
}

$sql = 'SELECT p.*, c.category_name,
               (SELECT COALESCE(SUM(oi.quantity), 0)
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.order_id
                WHERE oi.product_id = p.product_id AND o.order_status <> \'Cancelled\') AS sold_count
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
if ($minPrice !== null) {
    $sql .= ' AND p.price >= ?';
    $types .= 'd';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $sql .= ' AND p.price <= ?';
    $types .= 'd';
    $params[] = $maxPrice;
}

if ($sort === 'newest') {
    $sql .= ' ORDER BY p.product_id DESC';
} elseif ($sort === 'price_asc') {
    $sql .= ' ORDER BY p.price ASC, p.product_id DESC';
} elseif ($sort === 'price_desc') {
    $sql .= ' ORDER BY p.price DESC, p.product_id DESC';
} elseif ($sort === 'best_seller') {
    $sql .= ' ORDER BY sold_count DESC, p.product_id DESC';
} else {
    $sql .= ' ORDER BY c.category_id ASC, p.product_id DESC';
}

$products = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$prodRes = mysqli_stmt_get_result($stmt);
while ($prodRes && ($row = mysqli_fetch_assoc($prodRes))) {
    $row['sold_count'] = (int) ($row['sold_count'] ?? 0);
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
        'sort' => $sort,
        'min_price' => $minPrice,
        'max_price' => $maxPrice,
    ],
    'flashes' => get_flashes(),
];
