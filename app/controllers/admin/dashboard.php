<?php
declare(strict_types=1);

require_admin('../login.php');

$salesRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) AS total_sales, COUNT(*) AS total_orders FROM orders WHERE order_status != 'Cancelled'")) ?: [];
$lowStockRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products WHERE stock > 0 AND stock <= 5')) ?: [];
$outStockRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS total FROM products WHERE stock = 0')) ?: [];
$custRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")) ?: [];

$recentOrders = [];
$roRes = mysqli_query($conn, 'SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at, u.full_name, p.payment_status
                              FROM orders o
                              JOIN users u ON o.user_id = u.user_id
                              LEFT JOIN payments p ON o.order_id = p.order_id
                              ORDER BY o.created_at DESC LIMIT 5');
while ($roRes && ($row = mysqli_fetch_assoc($roRes))) {
    $recentOrders[] = $row;
}

$lowStockProducts = [];
$lsRes = mysqli_query($conn, 'SELECT product_id, product_name, stock, price FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5');
while ($lsRes && ($row = mysqli_fetch_assoc($lsRes))) {
    $lowStockProducts[] = $row;
}

$totalSales = (float) ($salesRow['total_sales'] ?? 0);

return [
    'stats' => [
        'total_sales' => $totalSales,
        'total_profit' => round($totalSales * 0.35, 2), // Placeholder margin sampai kolom cost_price ditambahkan di Backend P0
        'total_orders' => (int) ($salesRow['total_orders'] ?? 0),
        'low_stock_count' => (int) ($lowStockRow['total'] ?? 0),
        'out_of_stock_count' => (int) ($outStockRow['total'] ?? 0),
        'total_customers' => (int) ($custRow['total'] ?? 0),
    ],
    'recent_orders' => $recentOrders,
    'low_stock_products' => $lowStockProducts,
    'flashes' => get_flashes(),
];
