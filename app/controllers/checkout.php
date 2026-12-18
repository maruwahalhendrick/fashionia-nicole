<?php
declare(strict_types=1);

require_login('login.php');
$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('cart.php');
    $rawIds = $_POST['cart_item_ids'] ?? [];
    if (!is_array($rawIds)) {
        $rawIds = [$rawIds];
    }
    $selectedIds = [];
    foreach ($rawIds as $rawId) {
        $id = (int) $rawId;
        if ($id > 0) {
            $selectedIds[] = $id;
        }
    }
    $selectedIds = array_values(array_unique($selectedIds));
    if (empty($selectedIds)) {
        set_flash('error', t('flash.cart.select_required'));
        header('Location: cart.php');
        exit();
    }
    $_SESSION['checkout_item_ids'] = $selectedIds;
    header('Location: checkout.php');
    exit();
}

$selectedIds = array_map('intval', (array) ($_SESSION['checkout_item_ids'] ?? []));
$selectedIds = array_values(array_unique(array_filter($selectedIds, static fn (int $id): bool => $id > 0)));
if (empty($selectedIds)) {
    set_flash('error', t('flash.cart.select_required'));
    header('Location: cart.php');
    exit();
}

$placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
$sql = "SELECT ci.cart_item_id, ci.quantity, ci.selected_size, ci.selected_color,
               p.product_id, p.product_name, p.price, p.image, p.stock,
               (SELECT pv.price FROM product_variants pv WHERE pv.product_id = ci.product_id AND pv.size = ci.selected_size) AS variant_price
        FROM carts c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE c.user_id = ? AND ci.cart_item_id IN ($placeholders)";
$types = 'i' . str_repeat('i', count($selectedIds));
$params = array_merge([$userId], $selectedIds);
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$promotions = get_active_promotions($conn);
$items = [];
$selectedCartIds = [];
$subtotal = 0.0;
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $qty = (int) $row['quantity'];
    $basePrice = $row['variant_price'] !== null ? (float) $row['variant_price'] : (float) $row['price'];
    $deal = best_product_promotion($promotions, (int) $row['product_id'], $basePrice);
    $row['original_price'] = $basePrice;
    $row['price'] = $deal['final'];
    $row['has_discount'] = $deal['promotion'] !== null && $deal['final'] < $basePrice;
    $row['promotion_name'] = $deal['promotion']['promotion_name'] ?? '';
    $row['image'] = get_product_color_thumbnail($conn, (int) $row['product_id'], (string) ($row['selected_color'] ?? ''), (string) ($row['image'] ?? ''));
    $row['line_total'] = $deal['final'] * $qty;
    $subtotal += $row['line_total'];
    $items[] = $row;
    $selectedCartIds[] = (int) $row['cart_item_id'];
}
mysqli_stmt_close($stmt);

if (empty($items)) {
    unset($_SESSION['checkout_item_ids']);
    set_flash('error', t('flash.cart.select_required'));
    header('Location: cart.php');
    exit();
}
$_SESSION['checkout_item_ids'] = $selectedCartIds;

$today = date('Y-m-d');
$activeVouchers = [];
$vStmt = mysqli_prepare(
    $conn,
    "SELECT voucher_code, description, discount_type, discount_value, minimum_purchase
     FROM vouchers
     WHERE status = 'active' AND start_date <= ? AND end_date >= ?
     ORDER BY minimum_purchase ASC"
);
mysqli_stmt_bind_param($vStmt, 'ss', $today, $today);
mysqli_stmt_execute($vStmt);
$vRes = mysqli_stmt_get_result($vStmt);
while ($vRes && ($vRow = mysqli_fetch_assoc($vRes))) {
    $activeVouchers[] = $vRow;
}
mysqli_stmt_close($vStmt);

$checkoutErrors = is_array($_SESSION['checkout_errors'] ?? null) ? $_SESSION['checkout_errors'] : [];
$checkoutOld = is_array($_SESSION['checkout_old'] ?? null) ? $_SESSION['checkout_old'] : [];
unset($_SESSION['checkout_errors'], $_SESSION['checkout_old']);

return [
    'items' => $items,
    'selected_ids' => $selectedCartIds,
    'subtotal' => $subtotal,
    'cart_count' => get_cart_count($conn, $userId),
    'payment_methods' => ['COD', 'Bank Transfer', 'E-Wallet'],
    'active_vouchers' => $activeVouchers,
    'shipping_options' => shipping_options(),
    'checkout_errors' => $checkoutErrors,
    'checkout_old' => $checkoutOld,
    'flashes' => get_flashes(),
];
