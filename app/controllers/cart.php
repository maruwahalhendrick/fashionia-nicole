<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];
$cartId = get_or_create_cart_id($conn, $userId);

$sql = 'SELECT ci.*, p.product_name, p.price, p.image, p.stock
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?
        ORDER BY ci.cart_item_id DESC';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $cartId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$items = [];
$subtotal = 0.0;
$cartCount = 0;
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $qty = (int) $row['quantity'];
    $row['line_total'] = (float) $row['price'] * $qty;
    $subtotal += $row['line_total'];
    $cartCount += $qty;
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
    'cart_count' => $cartCount,
    'flashes' => $flashes,
];
