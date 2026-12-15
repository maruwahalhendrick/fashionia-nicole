<?php
declare(strict_types=1);

require_admin('../login.php');

$allowedOrderStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$allowedPaymentStatuses = ['Pending', 'Paid', 'Failed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $orderStatus = (string) ($_POST['order_status'] ?? '');
    $paymentStatus = (string) ($_POST['payment_status'] ?? '');

    if ($orderId > 0 && in_array($orderStatus, $allowedOrderStatuses, true)) {
        $stmt = mysqli_prepare($conn, 'UPDATE orders SET order_status = ? WHERE order_id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $orderStatus, $orderId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if (in_array($paymentStatus, $allowedPaymentStatuses, true)) {
            $pStmt = mysqli_prepare($conn, 'UPDATE payments SET payment_status = ? WHERE order_id = ?');
            mysqli_stmt_bind_param($pStmt, 'si', $paymentStatus, $orderId);
            mysqli_stmt_execute($pStmt);
            mysqli_stmt_close($pStmt);
        }
        set_flash('success', 'Status pesanan berhasil diperbarui.');
    } else {
        set_flash('error', 'Data status pesanan tidak valid.');
    }
    header('Location: orders.php');
    exit();
}

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$sql = 'SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
               u.full_name, u.email,
               a.recipient_name, a.phone, a.full_address, a.city,
               p.payment_method, p.payment_status
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN addresses a ON o.address_id = a.address_id
        LEFT JOIN payments p ON o.order_id = p.order_id
        WHERE 1=1';
$types = '';
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedOrderStatuses, true)) {
    $sql .= ' AND o.order_status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE ? OR u.full_name LIKE ?)';
    $types .= 'ss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY o.created_at DESC';

$orders = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $orders[] = $row;
}
mysqli_stmt_close($stmt);

return [
    'orders' => $orders,
    'order_statuses' => $allowedOrderStatuses,
    'payment_statuses' => $allowedPaymentStatuses,
    'filters' => [
        'search' => $search,
        'status' => $statusFilter,
    ],
    'flashes' => get_flashes(),
];
