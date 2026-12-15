<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];
$orderNumber = trim((string) ($_GET['order'] ?? ''));

$order = null;
if ($orderNumber !== '') {
    $sql = 'SELECT o.order_number, o.total_amount, o.order_status, o.created_at,
                   p.payment_method, p.payment_status
            FROM orders o
            LEFT JOIN payments p ON o.order_id = p.order_id
            WHERE o.order_number = ? AND o.user_id = ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $orderNumber, $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        $order = mysqli_fetch_assoc($res) ?: null;
    }
    mysqli_stmt_close($stmt);
}

return [
    'order' => $order,
    'flashes' => get_flashes(),
];
