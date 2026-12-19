<?php
declare(strict_types=1);

require_admin('login.php');

$startDate = trim((string) ($_GET['start_date'] ?? ''));
$endDate = trim((string) ($_GET['end_date'] ?? ''));

$isValidDate = static fn(string $d): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
if ($startDate !== '' && !$isValidDate($startDate)) {
    $startDate = '';
}
if ($endDate !== '' && !$isValidDate($endDate)) {
    $endDate = '';
}

$sql = "SELECT o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.total_amount, o.order_status, o.created_at,
               u.full_name AS customer_name,
               MAX(COALESCE(p.payment_status, 'Pending')) AS payment_status,
               COALESCE(SUM(
                   (CASE WHEN oi.cost_price > 0 THEN oi.cost_price ELSE COALESCE(pr.cost_price, 0) END) * oi.quantity
               ), 0) AS cogs
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN payments p ON o.order_id = p.order_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products pr ON oi.product_id = pr.product_id
        WHERE o.order_status != 'Cancelled'
          AND EXISTS (
              SELECT 1 FROM payments pay
              WHERE pay.order_id = o.order_id AND pay.payment_status = 'Paid'
          )";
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
$sql .= ' GROUP BY o.order_id, o.order_number, o.voucher_code, o.discount_amount, o.total_amount, o.order_status, o.created_at, u.full_name ORDER BY o.created_at DESC, o.order_id DESC';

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
    $cogs = round((float) ($row['cogs'] ?? 0), 2);
    $profit = round($revenue - $cogs, 2);

    $row['revenue'] = $revenue;
    $row['cogs'] = $cogs;
    $row['profit'] = $profit;
    $rows[] = $row;

    $totalRevenue += $revenue;
    $totalCogs += $cogs;
}
mysqli_stmt_close($stmt);

$totalProfit = round($totalRevenue - $totalCogs, 2);
$marginPct = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0.0;

return [
    'rows' => $rows,
    'summary' => [
        'total_orders' => count($rows),
        'total_revenue' => round($totalRevenue, 2),
        'total_cogs' => round($totalCogs, 2),
        'total_profit' => $totalProfit,
        'margin_percent' => $marginPct,
    ],
    'filters' => [
        'start_date' => $startDate,
        'end_date' => $endDate,
    ],
    'flashes' => get_flashes(),
];
