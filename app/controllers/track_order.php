<?php
declare(strict_types=1);

$user = current_user();
$isGuest = $user === null;
$userId = $user ? (int) $user['user_id'] : 0;
$role = (string) ($user['role'] ?? 'customer');
$orderNumber = trim((string) ($_GET['order'] ?? ''));
$phone = trim((string) ($_GET['phone'] ?? ''));

$order = null;
$guestPhoneMissing = false;

if ($orderNumber !== '') {
    if ($isGuest) {
        if ($phone === '') {
            $guestPhoneMissing = true;
        } else {
            $stmt = mysqli_prepare(
                $conn,
                'SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.shipping_method, o.shipping_cost,
                        o.tracking_number, o.courier, o.total_amount, o.order_status, o.created_at,
                        p.payment_method, p.payment_status, p.proof_image,
                        a.recipient_name, a.phone, a.full_address, a.city
                 FROM orders o
                 LEFT JOIN payments p ON o.order_id = p.order_id
                 LEFT JOIN addresses a ON o.address_id = a.address_id
                 WHERE o.order_number = ?'
            );
            mysqli_stmt_bind_param($stmt, 's', $orderNumber);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $candidate = $res ? (mysqli_fetch_assoc($res) ?: null) : null;
            mysqli_stmt_close($stmt);
            if ($candidate !== null && normalize_phone_digits((string) ($candidate['phone'] ?? '')) === normalize_phone_digits($phone)) {
                $order = $candidate;
            }
        }
    } elseif ($role === 'admin') {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.shipping_method, o.shipping_cost,
                    o.tracking_number, o.courier, o.total_amount, o.order_status, o.created_at,
                    p.payment_method, p.payment_status, p.proof_image,
                    a.recipient_name, a.phone, a.full_address, a.city
             FROM orders o
             LEFT JOIN payments p ON o.order_id = p.order_id
             LEFT JOIN addresses a ON o.address_id = a.address_id
             WHERE o.order_number = ?'
        );
        mysqli_stmt_bind_param($stmt, 's', $orderNumber);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $order = $res ? (mysqli_fetch_assoc($res) ?: null) : null;
        mysqli_stmt_close($stmt);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.shipping_method, o.shipping_cost,
                    o.tracking_number, o.courier, o.total_amount, o.order_status, o.created_at,
                    p.payment_method, p.payment_status, p.proof_image,
                    a.recipient_name, a.phone, a.full_address, a.city
             FROM orders o
             LEFT JOIN payments p ON o.order_id = p.order_id
             LEFT JOIN addresses a ON o.address_id = a.address_id
             WHERE o.order_number = ? AND o.user_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'si', $orderNumber, $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $order = $res ? (mysqli_fetch_assoc($res) ?: null) : null;
        mysqli_stmt_close($stmt);
    }

    if ($order) {
        $order['items'] = [];
        $iStmt = mysqli_prepare($conn, 'SELECT product_name, quantity, price, selected_size, selected_color FROM order_items WHERE order_id = ? ORDER BY order_item_id ASC');
        $oid = (int) $order['order_id'];
        mysqli_stmt_bind_param($iStmt, 'i', $oid);
        mysqli_stmt_execute($iStmt);
        $iRes = mysqli_stmt_get_result($iStmt);
        while ($iRes && ($iRow = mysqli_fetch_assoc($iRes))) {
            $order['items'][] = $iRow;
        }
        mysqli_stmt_close($iStmt);
        $order['logs'] = get_order_status_logs($conn, $oid);
    }
}

return [
    'query_order' => $orderNumber,
    'phone' => $phone,
    'is_guest' => $isGuest,
    'guest_phone_missing' => $guestPhoneMissing,
    'order' => $order,
    'steps' => ['Pending', 'Processing', 'Shipped', 'Delivered'],
    'cart_count' => get_cart_count($conn, $isGuest ? null : $userId),
    'flashes' => get_flashes(),
];
