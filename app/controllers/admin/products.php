<?php
declare(strict_types=1);

require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'create');
    if ($action === 'create') {
        $categoryId = (int) ($_POST['category_id'] ?? 1);
        $name = trim((string) ($_POST['product_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $image = '';

        if ($name !== '' && $price >= 0) {
            $stmt = mysqli_prepare($conn, 'INSERT INTO products (category_id, product_name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'issdis', $categoryId, $name, $desc, $price, $stock, $image);
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Produk berhasil ditambahkan.');
            } else {
                set_flash('error', 'Gagal menambahkan produk.');
            }
            mysqli_stmt_close($stmt);
        } else {
            set_flash('error', 'Nama produk dan harga wajib diisi dengan benar.');
        }
    }
    header('Location: products.php');
    exit();
}

$search = trim((string) ($_GET['search'] ?? ''));
$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;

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

$editingProduct = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    foreach ($products as $p) {
        if ((int) $p['product_id'] === $editId) {
            $editingProduct = $p;
            break;
        }
    }
}

return [
    'products' => $products,
    'categories' => $categories,
    'editing_product' => $editingProduct,
    'filters' => [
        'search' => $search,
        'category' => $categoryId,
    ],
    'flashes' => get_flashes(),
];
