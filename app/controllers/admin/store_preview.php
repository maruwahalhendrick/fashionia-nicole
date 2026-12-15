<?php
declare(strict_types=1);

require_admin('../login.php');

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
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $products[] = $row;
}
mysqli_stmt_close($stmt);

return [
    'categories' => $categories,
    'products' => $products,
    'filters' => [
        'category' => $categoryId,
        'search' => $search,
    ],
    'flashes' => get_flashes(),
];
