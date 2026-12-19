<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];
$cartId = get_or_create_cart_id($conn, $userId);

$sql = 'SELECT ci.*, p.product_name, p.price, p.image, p.stock,
               (SELECT pv.price FROM product_variants pv WHERE pv.product_id = ci.product_id AND pv.size = ci.selected_size LIMIT 1) AS variant_price,
               (SELECT pv.stock FROM product_variants pv WHERE pv.product_id = ci.product_id AND pv.size = ci.selected_size LIMIT 1) AS variant_stock,
               EXISTS(SELECT 1 FROM product_variants pv WHERE pv.product_id = ci.product_id) AS has_variants
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?
        ORDER BY ci.cart_item_id DESC';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $cartId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$promotions = get_active_promotions($conn);

$items = [];
$subtotal = 0.0;
$cartCount = 0;
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $qty = (int) $row['quantity'];
    $basePrice = $row['variant_price'] !== null ? (float) $row['variant_price'] : (float) $row['price'];
    $deal = best_product_promotion($promotions, (int) $row['product_id'], $basePrice);
    $row['original_price'] = $basePrice;
    $row['unit_price'] = $deal['final'];
    $row['price'] = $deal['final'];
    $row['has_discount'] = $deal['promotion'] !== null && $deal['final'] < $basePrice;
    $row['promotion_name'] = $deal['promotion']['promotion_name'] ?? '';
    $hasVariants = (int) ($row['has_variants'] ?? 0) > 0;
    $row['available_stock'] = $hasVariants ? (int) ($row['variant_stock'] ?? 0) : (int) $row['stock'];
    $row['image'] = get_product_color_thumbnail($conn, (int) $row['product_id'], (string) ($row['selected_color'] ?? ''), (string) ($row['image'] ?? ''));
    $row['line_total'] = $deal['final'] * $qty;
    $subtotal += $row['line_total'];
    $cartCount += $qty;
    $items[] = $row;
}
mysqli_stmt_close($stmt);

$flashes = get_flashes();
if (isset($_GET['updated'])) {
    $flashes[] = ['type' => 'success', 'message' => t('flash.cart.updated')];
}
if (isset($_GET['removed'])) {
    $flashes[] = ['type' => 'success', 'message' => t('flash.cart.removed')];
}
if (($_GET['error'] ?? '') === 'stock') {
    $flashes[] = ['type' => 'error', 'message' => t('flash.cart.stock_exceeded')];
}

return [
    'items' => $items,
    'subtotal' => $subtotal,
    'cart_count' => $cartCount,
    'flashes' => $flashes,
];
