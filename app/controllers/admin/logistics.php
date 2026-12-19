<?php
declare(strict_types=1);

require_admin('login.php');

$allowedDeliveryStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('logistics.php');

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newStatus = (string) ($_POST['order_status'] ?? '');

    if ($orderId <= 0 || !in_array($newStatus, $allowedDeliveryStatuses, true)) {
        set_flash('error', t('flash.delivery.invalid'));
    } else {
        $chk = mysqli_prepare(
            $conn,
            'SELECT o.order_status, p.payment_method, p.payment_status
             FROM orders o LEFT JOIN payments p ON o.order_id = p.order_id
             WHERE o.order_id = ?'
        );
        mysqli_stmt_bind_param($chk, 'i', $orderId);
        mysqli_stmt_execute($chk);
        $chkRes = mysqli_stmt_get_result($chk);
        $cur = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
        mysqli_stmt_close($chk);

        if (!$cur) {
            set_flash('error', t('flash.delivery.not_found'));
        } elseif (($cur['order_status'] ?? '') === 'Cancelled') {
            set_flash('error', t('flash.delivery.cancelled'));
        } else {
            $stmt = mysqli_prepare($conn, 'UPDATE orders SET order_status = ? WHERE order_id = ?');
            mysqli_stmt_bind_param($stmt, 'si', $newStatus, $orderId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ((string) ($cur['order_status'] ?? '') !== $newStatus) {
                log_order_status($conn, $orderId, $newStatus, t('order.log.delivery_update'));
            }

            if ($newStatus === 'Delivered' && ($cur['payment_method'] ?? '') === 'COD' && ($cur['payment_status'] ?? '') === 'Pending') {
                $now = date('Y-m-d H:i:s');
                $pStmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'Paid', payment_date = ? WHERE order_id = ?");
                mysqli_stmt_bind_param($pStmt, 'si', $now, $orderId);
                mysqli_stmt_execute($pStmt);
                mysqli_stmt_close($pStmt);
            }
            set_flash('success', t('flash.delivery.updated', [':status' => status_label($newStatus)]));
        }
    }

    header('Location: logistics.php');
    exit();
}

$search = trim((string) ($_GET['search'] ?? ''));
$sql = 'SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
               o.courier, o.tracking_number, o.shipping_method,
               u.full_name, u.email, a.recipient_name, a.phone, a.full_address, a.city
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN addresses a ON o.address_id = a.address_id
        WHERE 1=1';
$types = '';
$params = [];
if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE ? OR a.recipient_name LIKE ? OR a.city LIKE ? OR a.phone LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR o.courier LIKE ? OR o.tracking_number LIKE ? OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.order_id AND oi.product_name LIKE ?))';
    $types .= 'sssssssss';
    $like = '%' . $search . '%';
    for ($i = 0; $i < 9; $i++) {
        $params[] = $like;
    }
}
$sql .= ' ORDER BY o.created_at DESC, o.order_id DESC';

$deliveries = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $deliveries[] = $row;
}
mysqli_stmt_close($stmt);

$deliveryItemsByOrder = [];
if ($deliveries !== []) {
    $diRes = mysqli_query($conn, 'SELECT order_id, product_name FROM order_items ORDER BY order_item_id ASC');
    while ($diRes && ($diRow = mysqli_fetch_assoc($diRes))) {
        $deliveryItemsByOrder[(int) $diRow['order_id']][] = (string) $diRow['product_name'];
    }
    foreach ($deliveries as &$dRow) {
        $dRow['item_names'] = $deliveryItemsByOrder[(int) $dRow['order_id']] ?? [];
    }
    unset($dRow);
}

return [
    'deliveries' => $deliveries,
    'delivery_statuses' => $allowedDeliveryStatuses,
    'filters' => ['search' => $search],
    'flashes' => get_flashes(),
];
