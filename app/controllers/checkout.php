<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];

$sql = 'SELECT ci.quantity, p.product_id, p.product_name, p.price, p.image, p.stock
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
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $row['line_total'] = (float) $row['price'] * (int) $row['quantity'];
    $subtotal += $row['line_total'];
    $items[] = $row;
}
mysqli_stmt_close($stmt);

return [
    'items' => $items,
    'subtotal' => $subtotal,
    'payment_methods' => ['COD', 'Bank Transfer', 'E-Wallet'],
    'flashes' => get_flashes(),
];
