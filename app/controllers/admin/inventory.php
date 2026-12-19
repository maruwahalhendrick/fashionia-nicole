<?php
declare(strict_types=1);

require_admin('login.php');

$filter = (string) ($_GET['filter'] ?? 'all');
if (!in_array($filter, ['all', 'low', 'out'], true)) {
    $filter = 'all';
}
$search = trim((string) ($_GET['search'] ?? ''));

$sql = 'SELECT p.*, c.category_name,
               EXISTS(SELECT 1 FROM product_variants pv WHERE pv.product_id = p.product_id) AS has_variants
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE 1=1';
$types = '';
$params = [];

if ($filter === 'low') {
    $sql .= ' AND p.stock > 0 AND p.stock <= 5';
} elseif ($filter === 'out') {
    $sql .= ' AND p.stock = 0';
}
if ($search !== '') {
    $sql .= ' AND p.product_name LIKE ?';
    $types .= 's';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY p.stock ASC, p.product_id DESC';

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

$variantsByProduct = [];
$vRes = mysqli_query($conn, 'SELECT product_id, size, stock FROM product_variants ORDER BY variant_id ASC');
while ($vRes && ($vRow = mysqli_fetch_assoc($vRes))) {
    $variantsByProduct[(int) $vRow['product_id']][] = [
        'size' => (string) $vRow['size'],
        'stock' => (int) $vRow['stock'],
    ];
}
foreach ($products as &$prodRow) {
    $prodRow['variant_list'] = $variantsByProduct[(int) $prodRow['product_id']] ?? [];
}
unset($prodRow);

$lowRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products WHERE stock > 0 AND stock <= 5')) ?: [];
$outRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products WHERE stock = 0')) ?: [];
$allRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products')) ?: [];

return [
    'products' => $products,
    'summary' => [
        'total_sku' => (int) ($allRow['total'] ?? 0),
        'low_stock' => (int) ($lowRow['total'] ?? 0),
        'out_of_stock' => (int) ($outRow['total'] ?? 0),
    ],
    'filters' => [
        'filter' => $filter,
        'search' => $search,
    ],
    'flashes' => get_flashes(),
];
