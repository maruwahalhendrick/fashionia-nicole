<?php
declare(strict_types=1);

require_admin('../login.php');

$search = trim((string) ($_GET['search'] ?? ''));
$sql = 'SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
               u.full_name, a.recipient_name, a.phone, a.full_address, a.city
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN addresses a ON o.address_id = a.address_id
        WHERE 1=1';
$types = '';
$params = [];
if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE ? OR a.recipient_name LIKE ? OR a.city LIKE ?)';
    $types .= 'sss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY o.created_at DESC';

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

return [
    'deliveries' => $deliveries,
    'filters' => ['search' => $search],
    'flashes' => get_flashes(),
];
