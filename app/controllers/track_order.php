<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];
$role = (string) ($_SESSION['role'] ?? 'customer');
$orderNumber = trim((string) ($_GET['order'] ?? ''));

$order = null;
if ($orderNumber !== '') {
    if ($role === 'admin') {
        $sql = 'SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.total_amount, o.order_status, o.created_at,
                       p.payment_method, p.payment_status,
                       a.recipient_name, a.phone, a.full_address, a.city
                FROM orders o
                LEFT JOIN payments p ON o.order_id = p.order_id
                LEFT JOIN addresses a ON o.address_id = a.address_id
                WHERE o.order_number = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $orderNumber);
    } else {
        $sql = 'SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.total_amount, o.order_status, o.created_at,
                       p.payment_method, p.payment_status,
                       a.recipient_name, a.phone, a.full_address, a.city
                FROM orders o
                LEFT JOIN payments p ON o.order_id = p.order_id
                LEFT JOIN addresses a ON o.address_id = a.address_id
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

    if ($order) {
        $order['items'] = [];
        $iStmt = mysqli_prepare($conn, 'SELECT product_name, quantity, price FROM order_items WHERE order_id = ?');
        $oid = (int) $order['order_id'];
        mysqli_stmt_bind_param($iStmt, 'i', $oid);
        mysqli_stmt_execute($iStmt);
        $iRes = mysqli_stmt_get_result($iStmt);
        while ($iRes && ($iRow = mysqli_fetch_assoc($iRes))) {
            $order['items'][] = $iRow;
        }
        mysqli_stmt_close($iStmt);
    }
}

return [
    'query_order' => $orderNumber,
    'order' => $order,
    'steps' => ['Pending', 'Processing', 'Shipped', 'Delivered'],
    'cart_count' => get_cart_count($conn, $userId),
    'flashes' => get_flashes(),
];
