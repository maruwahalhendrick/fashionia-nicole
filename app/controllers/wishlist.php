<?php
declare(strict_types=1);

require_login('login.php');
$user = current_user();
if (($user['role'] ?? '') === 'admin') {
    header('Location: admin/dashboard.php');
    exit();
}

$userId = (int) $user['user_id'];
$promotions = get_active_promotions($conn);

$sql = 'SELECT p.*, c.category_name, w.created_at AS saved_at,
               (SELECT COALESCE(SUM(oi.quantity), 0)
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.order_id
                WHERE oi.product_id = p.product_id AND o.order_status <> \'Cancelled\') AS sold_count
        FROM wishlists w
        JOIN products p ON w.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE w.user_id = ?
        ORDER BY w.wishlist_id DESC';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$products = [];
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $row['sold_count'] = (int) ($row['sold_count'] ?? 0);
    $row['colors'] = [];
    $products[] = $row;
}
mysqli_stmt_close($stmt);

if ($products !== []) {
    $ids = array_map(static fn (array $p): int => (int) $p['product_id'], $products);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $cStmt = mysqli_prepare($conn, "SELECT product_id, color_name FROM product_colors WHERE product_id IN ($placeholders) ORDER BY color_id ASC");
    if ($cStmt) {
        mysqli_stmt_bind_param($cStmt, $types, ...$ids);
        mysqli_stmt_execute($cStmt);
        $cRes = mysqli_stmt_get_result($cStmt);
        $colorMap = [];
        while ($cRes && ($cRow = mysqli_fetch_assoc($cRes))) {
            $colorMap[(int) $cRow['product_id']][] = (string) $cRow['color_name'];
        }
        mysqli_stmt_close($cStmt);
        foreach ($products as &$p) {
            $p['colors'] = $colorMap[(int) $p['product_id']] ?? [];
        }
        unset($p);
    }
    $products = decorate_products_with_pricing($products, $promotions);
}

$wishlistIds = array_map(static fn (array $p): int => (int) $p['product_id'], $products);

return [
    'products' => $products,
    'wishlist_ids' => $wishlistIds,
    'cart_count' => get_cart_count($conn, $userId),
    'flashes' => get_flashes(),
];
