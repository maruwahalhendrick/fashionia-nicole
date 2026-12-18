<?php
declare(strict_types=1);

require_admin('login.php');

$salesRow = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(o.total_amount), 0) AS total_sales,
            COUNT(*) AS total_orders
     FROM orders o
     WHERE o.order_status != 'Cancelled'
       AND EXISTS (
           SELECT 1 FROM payments p
           WHERE p.order_id = o.order_id AND p.payment_status = 'Paid'
       )"
)) ?: [];

$cogsRow = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(
                (CASE WHEN oi.cost_price > 0 THEN oi.cost_price ELSE COALESCE(p.cost_price, 0) END) * oi.quantity
            ), 0) AS total_cogs
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.order_id
     LEFT JOIN products p ON oi.product_id = p.product_id
     WHERE o.order_status != 'Cancelled'
       AND EXISTS (
           SELECT 1 FROM payments pay
           WHERE pay.order_id = o.order_id AND pay.payment_status = 'Paid'
       )"
)) ?: [];

$statusBreakdown = [
    'Pending' => 0,
    'Processing' => 0,
    'Shipped' => 0,
    'Delivered' => 0,
    'Cancelled' => 0,
];
$stRes = mysqli_query($conn, 'SELECT order_status, COUNT(*) AS cnt FROM orders GROUP BY order_status');
while ($stRes && ($row = mysqli_fetch_assoc($stRes))) {
    $key = (string) $row['order_status'];
    if (array_key_exists($key, $statusBreakdown)) {
        $statusBreakdown[$key] = (int) $row['cnt'];
    }
}

$lowStockRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products WHERE stock > 0 AND stock <= 5')) ?: [];
$outStockRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products WHERE stock = 0')) ?: [];
$custRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")) ?: [];

$recentOrders = [];
$roRes = mysqli_query(
    $conn,
    'SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
            u.full_name, COALESCE(p.payment_status, \'Pending\') AS payment_status
     FROM orders o
     JOIN users u ON o.user_id = u.user_id
     LEFT JOIN payments p ON o.order_id = p.order_id
     ORDER BY o.created_at DESC, o.order_id DESC
     LIMIT 5'
);
while ($roRes && ($row = mysqli_fetch_assoc($roRes))) {
    $recentOrders[] = $row;
}

$lowStockProducts = [];
$lsRes = mysqli_query(
    $conn,
    'SELECT product_id, product_name, stock, price
     FROM products
     WHERE stock <= 5
     ORDER BY stock ASC, product_id DESC
     LIMIT 5'
);
while ($lsRes && ($row = mysqli_fetch_assoc($lsRes))) {
    $lowStockProducts[] = $row;
}

// Daily revenue, profit, and paid order count for the last 14 days.
$dailySales = [];
$days = 14;
$today = new DateTimeImmutable('today');
$startDay = $today->modify('-' . ($days - 1) . ' days');
for ($i = 0; $i < $days; $i++) {
    $date = $startDay->modify('+' . $i . ' days')->format('Y-m-d');
    $dailySales[$date] = [
        'date' => $date,
        'label' => date('d/m', strtotime($date)),
        'orders' => 0,
        'revenue' => 0.0,
        'profit' => 0.0,
    ];
}
$dailyStartSql = $startDay->format('Y-m-d');
$dsRes = mysqli_query(
    $conn,
    "SELECT o.order_id, DATE(o.created_at) AS sale_date, o.total_amount,
            COALESCE(SUM(
                (CASE WHEN oi.cost_price > 0 THEN oi.cost_price ELSE COALESCE(pr.cost_price, 0) END) * oi.quantity
            ), 0) AS cogs
     FROM orders o
     LEFT JOIN order_items oi ON o.order_id = oi.order_id
     LEFT JOIN products pr ON oi.product_id = pr.product_id
     WHERE o.order_status != 'Cancelled'
       AND EXISTS (
           SELECT 1 FROM payments p
           WHERE p.order_id = o.order_id AND p.payment_status = 'Paid'
       )
       AND DATE(o.created_at) >= '{$dailyStartSql}'
     GROUP BY o.order_id, DATE(o.created_at), o.total_amount"
);
while ($dsRes && ($row = mysqli_fetch_assoc($dsRes))) {
    $date = (string) $row['sale_date'];
    if (!isset($dailySales[$date])) {
        continue;
    }
    $revenue = (float) $row['total_amount'];
    $cogs = (float) ($row['cogs'] ?? 0);
    $dailySales[$date]['orders']++;
    $dailySales[$date]['revenue'] = round($dailySales[$date]['revenue'] + $revenue, 2);
    $dailySales[$date]['profit'] = round($dailySales[$date]['profit'] + ($revenue - $cogs), 2);
}
$dailySales = array_values($dailySales);

// Paid, non-cancelled orders grouped by payment method.
$paymentMethods = [];
$pmRes = mysqli_query(
    $conn,
    "SELECT COALESCE(p.payment_method, 'Unknown') AS payment_method,
            COUNT(DISTINCT p.order_id) AS order_count,
            COALESCE(SUM(o.total_amount), 0) AS revenue
     FROM payments p
     JOIN orders o ON p.order_id = o.order_id
     WHERE p.payment_status = 'Paid'
       AND o.order_status != 'Cancelled'
     GROUP BY p.payment_method
     ORDER BY revenue DESC"
);
while ($pmRes && ($row = mysqli_fetch_assoc($pmRes))) {
    $paymentMethods[] = [
        'payment_method' => (string) $row['payment_method'],
        'order_count' => (int) $row['order_count'],
        'revenue' => round((float) $row['revenue'], 2),
    ];
}

// Top five products by item revenue from paid, non-cancelled orders.
$topProducts = [];
$tpRes = mysqli_query(
    $conn,
    "SELECT oi.product_id, oi.product_name,
            COALESCE(SUM(oi.quantity), 0) AS units_sold,
            COALESCE(SUM(oi.quantity * oi.price), 0) AS revenue,
            COALESCE(SUM(
                (CASE WHEN oi.cost_price > 0 THEN oi.cost_price ELSE COALESCE(pr.cost_price, 0) END) * oi.quantity
            ), 0) AS cogs
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.order_id
     LEFT JOIN products pr ON oi.product_id = pr.product_id
     WHERE o.order_status != 'Cancelled'
       AND EXISTS (
           SELECT 1 FROM payments pay
           WHERE pay.order_id = o.order_id AND pay.payment_status = 'Paid'
       )
     GROUP BY oi.product_id, oi.product_name
     ORDER BY revenue DESC
     LIMIT 5"
);
while ($tpRes && ($row = mysqli_fetch_assoc($tpRes))) {
    $revenue = (float) $row['revenue'];
    $cogs = (float) $row['cogs'];
    $topProducts[] = [
        'product_id' => (int) ($row['product_id'] ?? 0),
        'product_name' => (string) $row['product_name'],
        'units_sold' => (int) $row['units_sold'],
        'revenue' => round($revenue, 2),
        'profit' => round($revenue - $cogs, 2),
    ];
}

$totalSales = (float) ($salesRow['total_sales'] ?? 0);
$totalCogs = (float) ($cogsRow['total_cogs'] ?? 0);
$totalProfit = round($totalSales - $totalCogs, 2);
$totalOrders = (int) ($salesRow['total_orders'] ?? 0);

return [
    'stats' => [
        'total_sales' => $totalSales,
        'total_cogs' => $totalCogs,
        'total_profit' => $totalProfit,
        'total_orders' => $totalOrders,
        'average_order_value' => $totalOrders > 0 ? round($totalSales / $totalOrders, 2) : 0.0,
        'profit_margin' => $totalSales > 0 ? round(($totalProfit / $totalSales) * 100, 1) : 0.0,
        'orders_by_status' => $statusBreakdown,
        'low_stock_count' => (int) ($lowStockRow['total'] ?? 0),
        'out_of_stock_count' => (int) ($outStockRow['total'] ?? 0),
        'total_customers' => (int) ($custRow['total'] ?? 0),
    ],
    'recent_orders' => $recentOrders,
    'low_stock_products' => $lowStockProducts,
    'daily_sales' => $dailySales,
    'payment_methods' => $paymentMethods,
    'top_products' => $topProducts,
    'flashes' => get_flashes(),
];
