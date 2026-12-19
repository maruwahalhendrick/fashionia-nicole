<?php
declare(strict_types=1);

require_admin('login.php');

$allowedOrderStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$allowedPaymentStatuses = ['Pending', 'Paid', 'Failed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('orders.php');

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newOrderStatus = (string) ($_POST['order_status'] ?? '');
    $newPaymentStatus = (string) ($_POST['payment_status'] ?? '');
    $hasTrackingInput = array_key_exists('tracking_number', $_POST) || array_key_exists('courier', $_POST);
    $postedTracking = trim((string) ($_POST['tracking_number'] ?? ''));
    $postedCourier = trim((string) ($_POST['courier'] ?? ''));
    if (function_exists('mb_substr')) {
        $postedTracking = mb_substr($postedTracking, 0, 100);
        $postedCourier = mb_substr($postedCourier, 0, 50);
    } else {
        $postedTracking = substr($postedTracking, 0, 100);
        $postedCourier = substr($postedCourier, 0, 50);
    }
    if (strlen($postedTracking) > 100 || strlen($postedCourier) > 50) {
        set_flash('error', t('flash.order.invalid_status'));
        header('Location: orders.php');
        exit();
    }

    if ($orderId <= 0 || !in_array($newOrderStatus, $allowedOrderStatuses, true)) {
        set_flash('error', t('flash.order.invalid_status'));
        header('Location: orders.php');
        exit();
    }

    $curStmt = mysqli_prepare(
        $conn,
        'SELECT o.order_status, o.tracking_number, o.courier, p.payment_method, p.payment_status, p.payment_date
         FROM orders o
         LEFT JOIN payments p ON o.order_id = p.order_id
         WHERE o.order_id = ?'
    );
    mysqli_stmt_bind_param($curStmt, 'i', $orderId);
    mysqli_stmt_execute($curStmt);
    $curRes = mysqli_stmt_get_result($curStmt);
    $current = $curRes ? mysqli_fetch_assoc($curRes) : null;
    mysqli_stmt_close($curStmt);

    if (!$current) {
        set_flash('error', t('flash.order.not_found'));
        header('Location: orders.php');
        exit();
    }

    $oldOrderStatus = (string) $current['order_status'];
    $effectiveTracking = $hasTrackingInput ? $postedTracking : (string) ($current['tracking_number'] ?? '');
    $effectiveCourier = $hasTrackingInput ? $postedCourier : (string) ($current['courier'] ?? '');
    $effectiveTracking = $effectiveTracking !== '' ? $effectiveTracking : null;
    $effectiveCourier = $effectiveCourier !== '' ? $effectiveCourier : null;

    if ($oldOrderStatus === 'Cancelled' && $newOrderStatus !== 'Cancelled') {
        set_flash('error', t('flash.order.cancel_final'));
        header('Location: orders.php');
        exit();
    }

    // Determine effective payment status
    $effectivePaymentStatus = in_array($newPaymentStatus, $allowedPaymentStatuses, true)
        ? $newPaymentStatus
        : (string) ($current['payment_status'] ?? 'Pending');

    // Auto-mark COD as Paid when Delivered if admin didn't explicitly mark Failed
    if ($newOrderStatus === 'Delivered' && ($current['payment_method'] ?? '') === 'COD' && $effectivePaymentStatus === 'Pending') {
        $effectivePaymentStatus = 'Paid';
    }

    mysqli_begin_transaction($conn);
    try {
        // Restore stock atomically if transitioning into Cancelled
        if ($oldOrderStatus !== 'Cancelled' && $newOrderStatus === 'Cancelled') {
            $iStmt = mysqli_prepare($conn, 'SELECT product_id, quantity, selected_size FROM order_items WHERE order_id = ?');
            mysqli_stmt_bind_param($iStmt, 'i', $orderId);
            mysqli_stmt_execute($iStmt);
            $iRes = mysqli_stmt_get_result($iStmt);
            $restoreItems = [];
            while ($iRes && ($row = mysqli_fetch_assoc($iRes))) {
                if ($row['product_id'] !== null) {
                    $restoreItems[] = $row;
                }
            }
            mysqli_stmt_close($iStmt);

            $rStmt = mysqli_prepare($conn, 'UPDATE products SET stock = stock + ? WHERE product_id = ?');
            $rvStmt = mysqli_prepare($conn, 'UPDATE product_variants SET stock = stock + ? WHERE product_id = ? AND size = ?');
            foreach ($restoreItems as $ri) {
                $qty = (int) $ri['quantity'];
                $pid = (int) $ri['product_id'];
                $sizeLabel = trim((string) ($ri['selected_size'] ?? ''));
                $restoredVariant = false;
                if ($sizeLabel !== '') {
                    mysqli_stmt_bind_param($rvStmt, 'iis', $qty, $pid, $sizeLabel);
                    mysqli_stmt_execute($rvStmt);
                    $restoredVariant = mysqli_stmt_affected_rows($rvStmt) === 1;
                }
                if ($restoredVariant) {
                    sync_product_total_stock($conn, $pid);
                } else {
                    mysqli_stmt_bind_param($rStmt, 'ii', $qty, $pid);
                    mysqli_stmt_execute($rStmt);
                }
            }
            mysqli_stmt_close($rStmt);
            mysqli_stmt_close($rvStmt);
        }

        $uOrd = mysqli_prepare($conn, 'UPDATE orders SET order_status = ?, tracking_number = ?, courier = ? WHERE order_id = ?');
        mysqli_stmt_bind_param($uOrd, 'sssi', $newOrderStatus, $effectiveTracking, $effectiveCourier, $orderId);
        mysqli_stmt_execute($uOrd);
        mysqli_stmt_close($uOrd);

        if ($oldOrderStatus !== $newOrderStatus) {
            log_order_status($conn, $orderId, $newOrderStatus, t('order.log.admin_update'));
        }

        $paymentDate = $current['payment_date'];
        if ($effectivePaymentStatus === 'Paid' && empty($paymentDate)) {
            $paymentDate = date('Y-m-d H:i:s');
        }

        $uPay = mysqli_prepare($conn, 'UPDATE payments SET payment_status = ?, payment_date = ? WHERE order_id = ?');
        mysqli_stmt_bind_param($uPay, 'ssi', $effectivePaymentStatus, $paymentDate, $orderId);
        mysqli_stmt_execute($uPay);
        mysqli_stmt_close($uPay);

        mysqli_commit($conn);
        set_flash('success', t('flash.order.updated'));
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        set_flash('error', t('flash.order.update_failed'));
    }

    header('Location: orders.php');
    exit();
}

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$paymentFilter = trim((string) ($_GET['payment_status'] ?? ''));

$sql = "SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.shipping_method, o.shipping_cost,
               o.tracking_number, o.courier, o.total_amount, o.order_status, o.created_at,
               u.full_name, u.email,
               a.recipient_name, a.phone, a.full_address, a.city,
               COALESCE(p.payment_method, 'COD') AS payment_method,
               COALESCE(p.payment_status, 'Pending') AS payment_status,
               p.payment_date, p.proof_image
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN addresses a ON o.address_id = a.address_id
        LEFT JOIN payments p ON o.order_id = p.order_id
        WHERE 1=1";
$types = '';
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedOrderStatuses, true)) {
    $sql .= ' AND o.order_status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if ($paymentFilter !== '' && in_array($paymentFilter, $allowedPaymentStatuses, true)) {
    $sql .= " AND COALESCE(p.payment_status, 'Pending') = ?";
    $types .= 's';
    $params[] = $paymentFilter;
}
if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR a.recipient_name LIKE ? OR a.phone LIKE ? OR o.courier LIKE ? OR o.tracking_number LIKE ? OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.order_id AND oi.product_name LIKE ?))';
    $types .= 'ssssssss';
    $like = '%' . $search . '%';
    for ($i = 0; $i < 8; $i++) {
        $params[] = $like;
    }
}
$sql .= ' ORDER BY o.created_at DESC, o.order_id DESC';

$ordersById = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $row['items'] = [];
    $ordersById[(int) $row['order_id']] = $row;
}
mysqli_stmt_close($stmt);

// Attach order items to each order
if (!empty($ordersById)) {
    $itemsRes = mysqli_query($conn, 'SELECT order_id, product_id, product_name, quantity, price, selected_size, selected_color FROM order_items ORDER BY order_item_id ASC');
    while ($itemsRes && ($iRow = mysqli_fetch_assoc($itemsRes))) {
        $oid = (int) $iRow['order_id'];
        if (isset($ordersById[$oid])) {
            $ordersById[$oid]['items'][] = $iRow;
        }
    }
}

foreach ($ordersById as $oid => &$orderRow) {
    $orderRow['logs'] = get_order_status_logs($conn, (int) $oid);
}
unset($orderRow);

return [
    'orders' => array_values($ordersById),
    'order_statuses' => $allowedOrderStatuses,
    'payment_statuses' => $allowedPaymentStatuses,
    'filters' => [
        'search' => $search,
        'status' => $statusFilter,
        'payment_status' => $paymentFilter,
    ],
    'flashes' => get_flashes(),
];
