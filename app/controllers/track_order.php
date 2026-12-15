<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];
$role = (string) ($_SESSION['role'] ?? 'customer');
$orderNumber = trim((string) ($_GET['order'] ?? ''));

$order = null;
if ($orderNumber !== '') {
    if ($role === 'admin') {
        $sql = 'SELECT o.order_number, o.total_amount, o.order_status, o.created_at, p.payment_method, p.payment_status
                FROM orders o LEFT JOIN payments p ON o.order_id = p.order_id
                WHERE o.order_number = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $orderNumber);
    } else {
        $sql = 'SELECT o.order_number, o.total_amount, o.order_status, o.created_at, p.payment_method, p.payment_status
                FROM orders o LEFT JOIN payments p ON o.order_id = p.order_id
                WHERE o.order_number = ? AND o.user_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'si', $orderNumber, $userId);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        $order = mysqli_fetch_assoc($res) ?: null;
    }
    mysqli_stmt_close($stmt);
}

return [
    'query_order' => $orderNumber,
    'order' => $order,
    'steps' => ['Pending', 'Processing', 'Shipped', 'Delivered'],
    'flashes' => get_flashes(),
];
