<?php
declare(strict_types=1);

require_admin('../login.php');

$allowedOrderStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$allowedPaymentStatuses = ['Pending', 'Paid', 'Failed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('orders.php');

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newOrderStatus = (string) ($_POST['order_status'] ?? '');
    $newPaymentStatus = (string) ($_POST['payment_status'] ?? '');

    if ($orderId <= 0 || !in_array($newOrderStatus, $allowedOrderStatuses, true)) {
        set_flash('error', 'Data status pesanan tidak valid.');
        header('Location: orders.php');
        exit();
    }

    $curStmt = mysqli_prepare(
        $conn,
        'SELECT o.order_status, p.payment_method, p.payment_status, p.payment_date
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
        set_flash('error', 'Pesanan tidak ditemukan.');
        header('Location: orders.php');
        exit();
    }

    $oldOrderStatus = (string) $current['order_status'];

    if ($oldOrderStatus === 'Cancelled' && $newOrderStatus !== 'Cancelled') {
        set_flash('error', 'Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.');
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
            $iStmt = mysqli_prepare($conn, 'SELECT product_id, quantity FROM order_items WHERE order_id = ?');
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
            foreach ($restoreItems as $ri) {
                $qty = (int) $ri['quantity'];
                $pid = (int) $ri['product_id'];
                mysqli_stmt_bind_param($rStmt, 'ii', $qty, $pid);
                mysqli_stmt_execute($rStmt);
            }
            mysqli_stmt_close($rStmt);
        }

        $uOrd = mysqli_prepare($conn, 'UPDATE orders SET order_status = ? WHERE order_id = ?');
        mysqli_stmt_bind_param($uOrd, 'si', $newOrderStatus, $orderId);
        mysqli_stmt_execute($uOrd);
        mysqli_stmt_close($uOrd);

        $paymentDate = $current['payment_date'];
        if ($effectivePaymentStatus === 'Paid' && empty($paymentDate)) {
            $paymentDate = date('Y-m-d H:i:s');
        }

        $uPay = mysqli_prepare($conn, 'UPDATE payments SET payment_status = ?, payment_date = ? WHERE order_id = ?');
        mysqli_stmt_bind_param($uPay, 'ssi', $effectivePaymentStatus, $paymentDate, $orderId);
        mysqli_stmt_execute($uPay);
        mysqli_stmt_close($uPay);

        mysqli_commit($conn);
        set_flash('success', 'Status pesanan & pembayaran berhasil diperbarui.');
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        set_flash('error', 'Gagal memperbarui status pesanan.');
    }

    header('Location: orders.php');
    exit();
}

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$paymentFilter = trim((string) ($_GET['payment_status'] ?? ''));

$sql = "SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.total_amount, o.order_status, o.created_at,
               u.full_name, u.email,
               a.recipient_name, a.phone, a.full_address, a.city,
               COALESCE(p.payment_method, 'COD') AS payment_method,
               COALESCE(p.payment_status, 'Pending') AS payment_status,
               p.payment_date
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
    $sql .= ' AND p.payment_status = ?';
    $types .= 's';
    $params[] = $paymentFilter;
}
if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
    $types .= 'sss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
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
