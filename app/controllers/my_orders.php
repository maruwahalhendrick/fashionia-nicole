<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];

$sql = 'SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.shipping_method, o.shipping_cost, o.tracking_number, o.courier, o.total_amount, o.order_status, o.created_at,
               p.payment_method, p.payment_status, p.proof_image,
               oi.order_item_id, oi.product_id, oi.product_name, oi.quantity, oi.price, oi.selected_size, oi.selected_color
        FROM orders o
        LEFT JOIN payments p ON o.order_id = p.order_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC, o.order_id DESC';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$orders = [];
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $id = (int) $row['order_id'];
    if (!isset($orders[$id])) {
        $orders[$id] = [
            'order_id' => $id,
            'order_number' => $row['order_number'],
            'voucher_code' => $row['voucher_code'],
            'discount_amount' => (float) ($row['discount_amount'] ?? 0),
            'total_amount' => (float) $row['total_amount'],
            'shipping_method' => $row['shipping_method'] ?? 'pickup',
            'shipping_cost' => (float) ($row['shipping_cost'] ?? 0),
            'tracking_number' => $row['tracking_number'] ?? null,
            'courier' => $row['courier'] ?? null,
            'order_status' => $row['order_status'],
            'payment_method' => $row['payment_method'] ?? 'COD',
            'payment_status' => $row['payment_status'] ?? 'Pending',
            'proof_image' => $row['proof_image'] ?? null,
            'created_at' => $row['created_at'],
            'items' => [],
        ];
    }
    if ($row['order_item_id'] !== null) {
        $orders[$id]['items'][] = [
            'product_id' => (int) $row['product_id'],
            'product_name' => $row['product_name'],
            'quantity' => (int) $row['quantity'],
            'price' => (float) $row['price'],
            'selected_size' => $row['selected_size'],
            'selected_color' => $row['selected_color'],
        ];
    }
}
mysqli_stmt_close($stmt);

return [
    'orders' => array_values($orders),
    'cart_count' => get_cart_count($conn, $userId),
    'flashes' => get_flashes(),
];
