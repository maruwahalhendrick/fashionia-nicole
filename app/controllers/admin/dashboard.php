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

$dailySales = [];
$dsRes = mysqli_query(
    $conn,
    "SELECT DATE(o.created_at) AS sale_date,
            COUNT(*) AS order_count,
            COALESCE(SUM(o.total_amount), 0) AS revenue
     FROM orders o
     WHERE o.order_status != 'Cancelled'
       AND EXISTS (
           SELECT 1 FROM payments p
           WHERE p.order_id = o.order_id AND p.payment_status = 'Paid'
       )
     GROUP BY DATE(o.created_at)
     ORDER BY sale_date DESC
     LIMIT 7"
);
while ($dsRes && ($row = mysqli_fetch_assoc($dsRes))) {
    $dailySales[] = $row;
}
$dailySales = array_reverse($dailySales);

$totalSales = (float) ($salesRow['total_sales'] ?? 0);
$totalCogs = (float) ($cogsRow['total_cogs'] ?? 0);
$totalProfit = round($totalSales - $totalCogs, 2);

return [
    'stats' => [
        'total_sales' => $totalSales,
        'total_cogs' => $totalCogs,
        'total_profit' => $totalProfit,
        'total_orders' => (int) ($salesRow['total_orders'] ?? 0),
        'orders_by_status' => $statusBreakdown,
        'low_stock_count' => (int) ($lowStockRow['total'] ?? 0),
        'out_of_stock_count' => (int) ($outStockRow['total'] ?? 0),
        'total_customers' => (int) ($custRow['total'] ?? 0),
    ],
    'recent_orders' => $recentOrders,
    'low_stock_products' => $lowStockProducts,
    'daily_sales' => $dailySales,
    'flashes' => get_flashes(),
];
