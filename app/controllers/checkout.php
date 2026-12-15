<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];

$sql = 'SELECT ci.quantity, ci.selected_size, ci.selected_color,
               p.product_id, p.product_name, p.price, p.image, p.stock
        FROM carts c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE c.user_id = ?';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $userId);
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

$today = date('Y-m-d');
$activeVouchers = [];
$vStmt = mysqli_prepare(
    $conn,
    "SELECT voucher_code, description, discount_type, discount_value, minimum_purchase
     FROM vouchers
     WHERE status = 'active' AND start_date <= ? AND end_date >= ?
     ORDER BY minimum_purchase ASC"
);
mysqli_stmt_bind_param($vStmt, 'ss', $today, $today);
mysqli_stmt_execute($vStmt);
$vRes = mysqli_stmt_get_result($vStmt);
while ($vRes && ($vRow = mysqli_fetch_assoc($vRes))) {
    $activeVouchers[] = $vRow;
}
mysqli_stmt_close($vStmt);

return [
    'items' => $items,
    'subtotal' => $subtotal,
    'cart_count' => $cartCount,
    'payment_methods' => ['COD', 'Bank Transfer', 'E-Wallet'],
    'active_vouchers' => $activeVouchers,
    'flashes' => get_flashes(),
];
