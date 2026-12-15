<?php
declare(strict_types=1);

require_login('welcome.php');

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
$pStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM promotions
     WHERE status = 'active' AND start_date <= ? AND end_date >= ?
     ORDER BY promotion_id DESC LIMIT 5"
);
mysqli_stmt_bind_param($pStmt, 'ss', $today, $today);
mysqli_stmt_execute($pStmt);
$pRes = mysqli_stmt_get_result($pStmt);
while ($pRes && ($row = mysqli_fetch_assoc($pRes))) {
    $promotions[] = $row;
}
mysqli_stmt_close($pStmt);

return [
    'categories' => $categories,
    'products' => $products,
    'promotions' => $promotions,
    'cart_count' => get_cart_count($conn, (int) $_SESSION['user_id']),
    'filters' => [
        'category' => $categoryId,
        'search' => $search,
    ],
    'flashes' => get_flashes(),
];
