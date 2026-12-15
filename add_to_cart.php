<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$productId = (int) ($_POST['product_id'] ?? 0);
$redirectProduct = $productId > 0 ? 'product_details.php?id=' . $productId : 'index.php';
verify_csrf_or_redirect($redirectProduct);

$quantity = (int) ($_POST['quantity'] ?? 0);
$selectedSize = trim((string) ($_POST['selected_size'] ?? ''));
$selectedColor = trim((string) ($_POST['selected_color'] ?? ''));
$sizeVal = $selectedSize !== '' ? substr($selectedSize, 0, 20) : null;
$colorVal = $selectedColor !== '' ? substr($selectedColor, 0, 50) : null;
$userId = (int) $_SESSION['user_id'];

if ($productId <= 0 || $quantity <= 0) {
    set_flash('error', 'Produk atau jumlah tidak valid.');
    header('Location: ' . $redirectProduct);
    exit();
}

$stmt = mysqli_prepare($conn, 'SELECT product_name, stock FROM products WHERE product_id = ?');
mysqli_stmt_bind_param($stmt, 'i', $productId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$product = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$product) {
    set_flash('error', 'Produk tidak ditemukan.');
    header('Location: index.php');
    exit();
}

$availableStock = (int) $product['stock'];
if ($availableStock <= 0 || $quantity > $availableStock) {
    set_flash('error', 'Maaf, stok produk tidak mencukupi.');
    header('Location: ' . $redirectProduct);
    exit();
}

$cartId = get_or_create_cart_id($conn, $userId);

$stmt = mysqli_prepare($conn, 'SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
mysqli_stmt_bind_param($stmt, 'ii', $cartId, $productId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$existing = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if ($existing) {
    $newQty = (int) $existing['quantity'] + $quantity;
    if ($newQty > $availableStock) {
        set_flash('error', 'Jumlah total di keranjang melebihi stok tersedia (' . $availableStock . ').');
        header('Location: ' . $redirectProduct);
        exit();
    }
    $upd = mysqli_prepare($conn, 'UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');
    $cartItemId = (int) $existing['cart_item_id'];
    mysqli_stmt_bind_param($upd, 'ii', $newQty, $cartItemId);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
} else {
    $ins = mysqli_prepare(
        $conn,
        'INSERT INTO cart_items (cart_id, product_id, quantity, selected_size, selected_color) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($ins, 'iiiss', $cartId, $productId, $quantity, $sizeVal, $colorVal);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
}

set_flash('success', $product['product_name'] . ' berhasil ditambahkan ke keranjang.');
header('Location: cart.php');
exit();
