<?php
declare(strict_types=1);

require_admin('../login.php');

$search = trim((string) ($_GET['search'] ?? ''));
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
$sql .= ' GROUP BY u.user_id ORDER BY u.created_at DESC';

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

return [
    'customers' => $customers,
    'filters' => ['search' => $search],
    'flashes' => get_flashes(),
];
