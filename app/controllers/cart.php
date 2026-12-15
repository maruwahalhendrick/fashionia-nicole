<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, 'SELECT cart_id FROM carts WHERE user_id = ?');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$cart = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$cart) {
    $ins = mysqli_prepare($conn, 'INSERT INTO carts (user_id) VALUES (?)');
    mysqli_stmt_bind_param($ins, 'i', $userId);
    mysqli_stmt_execute($ins);
    $cartId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($ins);
} else {
    $cartId = (int) $cart['cart_id'];
}

$sql = 'SELECT ci.*, p.product_name, p.price, p.image, p.stock
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $cartId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$items = [];
$subtotal = 0.0;
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $row['line_total'] = (float) $row['price'] * (int) $row['quantity'];
    $subtotal += $row['line_total'];
    $items[] = $row;
}
mysqli_stmt_close($stmt);

$flashes = get_flashes();
if (isset($_GET['updated'])) {
    $flashes[] = ['type' => 'success', 'message' => 'Jumlah produk di keranjang diperbarui.'];
}
if (isset($_GET['removed'])) {
    $flashes[] = ['type' => 'success', 'message' => 'Produk dihapus dari keranjang.'];
}
if (($_GET['error'] ?? '') === 'stock') {
    $flashes[] = ['type' => 'error', 'message' => 'Jumlah melebihi stok produk yang tersedia.'];
}

return [
    'items' => $items,
    'subtotal' => $subtotal,
    'cart_count' => array_sum(array_map(fn($i) => (int) $i['quantity'], $items)),
    'flashes' => $flashes,
];
