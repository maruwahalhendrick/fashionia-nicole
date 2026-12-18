<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit();
}

verify_csrf_or_redirect('checkout.php');

$userId = (int) $_SESSION['user_id'];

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
$recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$fullAddress = trim((string) ($_POST['full_address'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));
$paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
$shippingMethod = trim((string) ($_POST['shipping_method'] ?? 'pickup'));
$voucherInput = trim((string) ($_POST['voucher_code'] ?? ''));

$allowedPaymentMethods = ['COD', 'Bank Transfer', 'E-Wallet'];
$checkoutErrors = [];
if ($recipientName === '') {
    $checkoutErrors['recipient_name'] = t('checkout.error_required');
}
$phoneNormalized = preg_replace('/[\s\-\.]/', '', $phone) ?? '';
if ($phone === '') {
    $checkoutErrors['phone'] = t('checkout.error_required');
} elseif (!preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', $phoneNormalized)) {
    $checkoutErrors['phone'] = t('checkout.error_phone');
}
if ($fullAddress === '') {
    $checkoutErrors['full_address'] = t('checkout.error_required');
}
if ($city === '') {
    $checkoutErrors['city'] = t('checkout.error_required');
}
if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
    $checkoutErrors['payment_method'] = t('flash.checkout.incomplete');
}
$shippingOption = get_shipping_option($shippingMethod);
if ($shippingOption === null) {
    $checkoutErrors['shipping_method'] = t('checkout.error_shipping');
    $shippingOption = get_shipping_option('pickup');
    $shippingMethod = 'pickup';
}
if ($checkoutErrors !== []) {
    $_SESSION['checkout_errors'] = $checkoutErrors;
    $_SESSION['checkout_old'] = [
        'recipient_name' => $recipientName,
        'phone' => $phone,
        'full_address' => $fullAddress,
        'city' => $city,
        'payment_method' => $paymentMethod,
        'shipping_method' => $shippingMethod,
        'voucher_code' => $voucherInput,
    ];
    set_flash('error', t('flash.checkout.incomplete'));
    header('Location: checkout.php');
    exit();
}

$cStmt = mysqli_prepare($conn, 'SELECT cart_id FROM carts WHERE user_id = ?');
mysqli_stmt_bind_param($cStmt, 'i', $userId);
mysqli_stmt_execute($cStmt);
$cRes = mysqli_stmt_get_result($cStmt);
$cart = $cRes ? mysqli_fetch_assoc($cRes) : null;
mysqli_stmt_close($cStmt);

if (!$cart) {
    set_flash('error', t('flash.cart.empty'));
    header('Location: cart.php');
    exit();
}

$cartId = (int) $cart['cart_id'];

if (empty($selectedIds)) {
    set_flash('error', t('flash.cart.select_required'));
    header('Location: cart.php');
    exit();
}

$idPlaceholders = implode(',', array_fill(0, count($selectedIds), '?'));
$iStmt = mysqli_prepare(
    $conn,
    "SELECT ci.cart_item_id, ci.product_id, ci.quantity, ci.selected_size, ci.selected_color,
            p.product_name, p.price, p.cost_price, p.stock,
            (SELECT pv.price FROM product_variants pv WHERE pv.product_id = ci.product_id AND pv.size = ci.selected_size) AS variant_price,
            (SELECT pv.stock FROM product_variants pv WHERE pv.product_id = ci.product_id AND pv.size = ci.selected_size LIMIT 1) AS variant_stock,
            (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = ci.product_id) AS variant_count
     FROM cart_items ci
     JOIN products p ON ci.product_id = p.product_id
     WHERE ci.cart_id = ? AND ci.cart_item_id IN ($idPlaceholders)"
);
$iTypes = 'i' . str_repeat('i', count($selectedIds));
$iParams = array_merge([$cartId], $selectedIds);
mysqli_stmt_bind_param($iStmt, $iTypes, ...$iParams);
mysqli_stmt_execute($iStmt);
$iRes = mysqli_stmt_get_result($iStmt);

$promotions = get_active_promotions($conn);
$items = [];
$orderedCartIds = [];
$subtotal = 0.0;
while ($iRes && ($row = mysqli_fetch_assoc($iRes))) {
    $availableStock = (int) $row['variant_count'] > 0 ? (int) ($row['variant_stock'] ?? 0) : (int) $row['stock'];
    if ((int) $row['quantity'] > $availableStock) {
        mysqli_stmt_close($iStmt);
        set_flash('error', t('flash.checkout.stock_insufficient', [':product' => $row['product_name']]));
        header('Location: cart.php');
        exit();
    }
    $basePrice = $row['variant_price'] !== null ? (float) $row['variant_price'] : (float) $row['price'];
    $deal = best_product_promotion($promotions, (int) $row['product_id'], $basePrice);
    $row['price'] = $deal['final'];
    $items[] = $row;
    $orderedCartIds[] = (int) $row['cart_item_id'];
    $subtotal += $deal['final'] * (int) $row['quantity'];
}
mysqli_stmt_close($iStmt);

if (empty($items)) {
    unset($_SESSION['checkout_item_ids']);
    set_flash('error', t('flash.cart.select_required'));
    header('Location: cart.php');
    exit();
}

mysqli_begin_transaction($conn);
$voucherErrorMessage = null;

try {
    // Validate optional voucher inside the transaction to avoid quota race conditions
    $voucherCheck = validate_voucher($conn, $voucherInput, $subtotal);
    if (!$voucherCheck['valid']) {
        $voucherErrorMessage = (string) ($voucherCheck['error'] ?? t('voucher.not_found'));
        throw new RuntimeException($voucherErrorMessage);
    }

    $appliedVoucherCode = $voucherCheck['voucher'] ? (string) $voucherCheck['voucher']['voucher_code'] : null;
    $discountAmount = (float) $voucherCheck['discount'];
    $shippingCost = round((float) $shippingOption['cost'], 2);
    $totalAmount = max(0.0, round($subtotal - $discountAmount + $shippingCost, 2));

    // 1. Save delivery address
    $addrStmt = mysqli_prepare(
        $conn,
        'INSERT INTO addresses (user_id, recipient_name, phone, full_address, city) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($addrStmt, 'issss', $userId, $recipientName, $phone, $fullAddress, $city);
    if (!mysqli_stmt_execute($addrStmt)) {
        throw new RuntimeException(t('error.address_save'));
    }
    $addressId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($addrStmt);

    // 2. Generate collision-resistant order number
    $orderNumber = 'FASH' . date('YmdHis') . strtoupper(bin2hex(random_bytes(2)));

    // 3. Save order header
    $ordStmt = mysqli_prepare(
        $conn,
        "INSERT INTO orders (user_id, address_id, order_number, voucher_code, discount_amount, shipping_method, shipping_cost, total_amount, order_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')"
    );
    mysqli_stmt_bind_param($ordStmt, 'iissdsdd', $userId, $addressId, $orderNumber, $appliedVoucherCode, $discountAmount, $shippingMethod, $shippingCost, $totalAmount);
    if (!mysqli_stmt_execute($ordStmt)) {
        throw new RuntimeException(t('error.order_save'));
    }
    $orderId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($ordStmt);

    // 4. Save each order item AND deduct stock atomically inside the loop
    $itemStmt = mysqli_prepare(
        $conn,
        'INSERT INTO order_items (order_id, product_id, product_name, quantity, price, cost_price, selected_size, selected_color)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stockStmt = mysqli_prepare(
        $conn,
        'UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?'
    );
    $variantLookupStmt = mysqli_prepare(
        $conn,
        'SELECT variant_id FROM product_variants WHERE product_id = ? AND size = ? LIMIT 1'
    );
    $variantStockStmt = mysqli_prepare(
        $conn,
        'UPDATE product_variants SET stock = stock - ? WHERE product_id = ? AND size = ? AND stock >= ?'
    );

    foreach ($items as $item) {
        $prodId = (int) $item['product_id'];
        $prodName = (string) $item['product_name'];
        $qty = (int) $item['quantity'];
        $price = (float) $item['price'];
        $costPrice = (float) ($item['cost_price'] ?? 0);
        $size = $item['selected_size'] ?? null;
        $color = $item['selected_color'] ?? null;

        mysqli_stmt_bind_param($itemStmt, 'iisiddss', $orderId, $prodId, $prodName, $qty, $price, $costPrice, $size, $color);
        if (!mysqli_stmt_execute($itemStmt)) {
            throw new RuntimeException(t('error.item_save'));
        }

        $sizeLabel = trim((string) ($size ?? ''));
        $hasVariant = false;
        if ($sizeLabel !== '') {
            mysqli_stmt_bind_param($variantLookupStmt, 'is', $prodId, $sizeLabel);
            mysqli_stmt_execute($variantLookupStmt);
            $vLookupRes = mysqli_stmt_get_result($variantLookupStmt);
            $hasVariant = $vLookupRes && mysqli_fetch_assoc($vLookupRes) !== null;
        }

        if ($hasVariant) {
            mysqli_stmt_bind_param($variantStockStmt, 'iisi', $qty, $prodId, $sizeLabel, $qty);
            if (!mysqli_stmt_execute($variantStockStmt) || mysqli_stmt_affected_rows($variantStockStmt) !== 1) {
                throw new RuntimeException(t('error.stock_insufficient', [':product' => $prodName]));
            }
            sync_product_total_stock($conn, $prodId);
        } else {
            mysqli_stmt_bind_param($stockStmt, 'iii', $qty, $prodId, $qty);
            if (!mysqli_stmt_execute($stockStmt) || mysqli_stmt_affected_rows($stockStmt) !== 1) {
                throw new RuntimeException(t('error.stock_insufficient', [':product' => $prodName]));
            }
        }
    }

    mysqli_stmt_close($itemStmt);
    mysqli_stmt_close($stockStmt);
    mysqli_stmt_close($variantLookupStmt);
    mysqli_stmt_close($variantStockStmt);

    // 5. Save simulated payment status
    $isPrepaid = in_array($paymentMethod, ['Bank Transfer', 'E-Wallet'], true);
    $paymentStatus = $isPrepaid ? 'Paid' : 'Pending';
    $paymentDate = $isPrepaid ? date('Y-m-d H:i:s') : null;

    $payStmt = mysqli_prepare(
        $conn,
        'INSERT INTO payments (order_id, payment_method, payment_status, payment_date) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($payStmt, 'isss', $orderId, $paymentMethod, $paymentStatus, $paymentDate);
    if (!mysqli_stmt_execute($payStmt)) {
        throw new RuntimeException(t('error.payment_save'));
    }
    mysqli_stmt_close($payStmt);

    // 5b. Log the initial order status for the tracking timeline.
    log_order_status($conn, $orderId, 'Pending', t('order.log.created'));

    // 6. Remove only the ordered items from the cart
    $orderedIds = array_values(array_unique($orderedCartIds));
    $clrPlaceholders = implode(',', array_fill(0, count($orderedIds), '?'));
    $clrStmt = mysqli_prepare($conn, "DELETE FROM cart_items WHERE cart_id = ? AND cart_item_id IN ($clrPlaceholders)");
    $clrTypes = 'i' . str_repeat('i', count($orderedIds));
    $clrParams = array_merge([$cartId], $orderedIds);
    mysqli_stmt_bind_param($clrStmt, $clrTypes, ...$clrParams);
    mysqli_stmt_execute($clrStmt);
    mysqli_stmt_close($clrStmt);

    mysqli_commit($conn);
    unset($_SESSION['checkout_item_ids']);

    set_flash('success', t('flash.order.created', [':order' => $orderNumber]));
    header('Location: order_success.php?order=' . urlencode($orderNumber));
    exit();
} catch (Throwable $e) {
    mysqli_rollback($conn);
    if ($voucherErrorMessage !== null) {
        $_SESSION['checkout_errors'] = ['voucher' => $voucherErrorMessage];
        $_SESSION['checkout_old'] = [
            'recipient_name' => $recipientName,
            'phone' => $phone,
            'full_address' => $fullAddress,
            'city' => $city,
            'payment_method' => $paymentMethod,
            'shipping_method' => $shippingMethod,
            'voucher_code' => $voucherInput,
        ];
    }
    set_flash('error', t('flash.checkout.failed_generic'));
    header('Location: checkout.php');
    exit();
}
