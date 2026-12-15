<?php
declare(strict_types=1);

require_admin('../login.php');

$startDate = trim((string) ($_GET['start_date'] ?? ''));
$endDate = trim((string) ($_GET['end_date'] ?? ''));

$sql = "SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
               u.full_name AS customer_name,
               COALESCE(p.payment_status, 'Pending') AS payment_status
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN payments p ON o.order_id = p.order_id
        WHERE o.order_status != 'Cancelled'";
$types = '';
$params = [];

if ($startDate !== '') {
    $sql .= ' AND DATE(o.created_at) >= ?';
    $types .= 's';
    $params[] = $startDate;
}
if ($endDate !== '') {
    $sql .= ' AND DATE(o.created_at) <= ?';
    $types .= 's';
    $params[] = $endDate;
}
$sql .= ' ORDER BY o.created_at DESC';

$rows = [];
$totalRevenue = 0.0;
$totalCogs = 0.0;

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $revenue = (float) $row['total_amount'];
    // Estimasi HPP 65% sebagai default sampai kolom cost_price ditambahkan di migrasi Backend P0
    $cogs = round($revenue * 0.65, 2);
    $profit = $revenue - $cogs;

    $row['revenue'] = $revenue;
    $row['cogs'] = $cogs;
    $row['profit'] = $profit;
    $rows[] = $row;

    $totalRevenue += $revenue;
    $totalCogs += $cogs;
}
mysqli_stmt_close($stmt);

$totalProfit = $totalRevenue - $totalCogs;
$marginPct = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0.0;

return [
    'rows' => $rows,
    'summary' => [
        'total_orders' => count($rows),
        'total_revenue' => $totalRevenue,
        'total_cogs' => $totalCogs,
        'total_profit' => $totalProfit,
        'margin_percent' => $marginPct,
    ],
    'filters' => [
        'start_date' => $startDate,
        'end_date' => $endDate,
    ],
    'flashes' => get_flashes(),
];
