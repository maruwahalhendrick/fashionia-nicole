<?php
declare(strict_types=1);

require_admin('login.php');

$search = trim((string) ($_GET['search'] ?? ''));
$selectedId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$sql = "SELECT u.user_id, u.full_name, u.email, u.phone, u.created_at,
               COUNT(o.order_id) AS total_orders,
               COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON u.user_id = o.user_id
        WHERE u.role = 'customer'";
$types = '';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $types .= 'sss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' GROUP BY u.user_id, u.full_name, u.email, u.phone, u.created_at ORDER BY u.created_at DESC, u.user_id DESC';

$customers = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $customers[] = $row;
}
mysqli_stmt_close($stmt);

$selectedCustomer = null;
if ($selectedId > 0) {
    $cStmt = mysqli_prepare($conn, "SELECT user_id, full_name, email, phone, created_at FROM users WHERE user_id = ? AND role = 'customer'");
    mysqli_stmt_bind_param($cStmt, 'i', $selectedId);
    mysqli_stmt_execute($cStmt);
    $cRes = mysqli_stmt_get_result($cStmt);
    $selectedCustomer = $cRes ? (mysqli_fetch_assoc($cRes) ?: null) : null;
    mysqli_stmt_close($cStmt);

    if ($selectedCustomer) {
        $selectedCustomer['orders'] = [];
        $oStmt = mysqli_prepare(
            $conn,
            "SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
                    COALESCE(p.payment_method, 'COD') AS payment_method,
                    COALESCE(p.payment_status, 'Pending') AS payment_status
             FROM orders o
             LEFT JOIN payments p ON o.order_id = p.order_id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC"
        );
        mysqli_stmt_bind_param($oStmt, 'i', $selectedId);
        mysqli_stmt_execute($oStmt);
        $oRes = mysqli_stmt_get_result($oStmt);
        while ($oRes && ($oRow = mysqli_fetch_assoc($oRes))) {
            $selectedCustomer['orders'][] = $oRow;
        }
        mysqli_stmt_close($oStmt);

        $selectedCustomer['addresses'] = [];
        $aStmt = mysqli_prepare($conn, 'SELECT recipient_name, phone, full_address, city FROM addresses WHERE user_id = ? ORDER BY address_id DESC');
        mysqli_stmt_bind_param($aStmt, 'i', $selectedId);
        mysqli_stmt_execute($aStmt);
        $aRes = mysqli_stmt_get_result($aStmt);
        while ($aRes && ($aRow = mysqli_fetch_assoc($aRes))) {
            $selectedCustomer['addresses'][] = $aRow;
        }
        mysqli_stmt_close($aStmt);
    }
}

return [
    'customers' => $customers,
    'selected_customer' => $selectedCustomer,
    'filters' => ['search' => $search],
    'flashes' => get_flashes(),
];
