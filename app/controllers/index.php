<?php
declare(strict_types=1);

require_login('welcome.php');

$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search = trim((string) ($_GET['search'] ?? ''));

$categories = [];
$catRes = mysqli_query($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
while ($catRes && ($row = mysqli_fetch_assoc($catRes))) {
    $categories[] = $row;
}

$sql = 'SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE 1=1';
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
$sql .= ' ORDER BY p.product_id DESC';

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

$promotions = [];
$promoRes = mysqli_query($conn, "SELECT * FROM promotions WHERE status = 'active' ORDER BY promotion_id DESC LIMIT 3");
while ($promoRes && ($row = mysqli_fetch_assoc($promoRes))) {
    $promotions[] = $row;
}

$cartCount = 0;
$userId = (int) $_SESSION['user_id'];
$cStmt = mysqli_prepare($conn, 'SELECT COALESCE(SUM(ci.quantity), 0) AS total_qty FROM cart_items ci JOIN carts c ON ci.cart_id = c.cart_id WHERE c.user_id = ?');
mysqli_stmt_bind_param($cStmt, 'i', $userId);
mysqli_stmt_execute($cStmt);
$cRes = mysqli_stmt_get_result($cStmt);
if ($cRes && ($cRow = mysqli_fetch_assoc($cRes))) {
    $cartCount = (int) ($cRow['total_qty'] ?? 0);
}
mysqli_stmt_close($cStmt);

return [
    'categories' => $categories,
    'products' => $products,
    'promotions' => $promotions,
    'cart_count' => $cartCount,
    'filters' => [
        'category' => $categoryId,
        'search' => $search,
    ],
    'flashes' => get_flashes(),
];
