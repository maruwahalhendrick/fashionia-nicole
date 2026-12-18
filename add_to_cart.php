<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$productId = (int) ($_POST['product_id'] ?? 0);
$redirectProduct = $productId > 0 ? 'product_details.php?id=' . $productId : 'index.php';
verify_csrf_or_redirect($redirectProduct);

$quantity = (int) ($_POST['quantity'] ?? 0);
$selectedSize = trim((string) ($_POST['selected_size'] ?? ''));
$selectedColor = trim((string) ($_POST['selected_color'] ?? ''));
$userId = (int) $_SESSION['user_id'];

if ($productId <= 0 || $quantity <= 0) {
    set_flash('error', t('flash.cart.invalid_add'));
    header('Location: ' . $redirectProduct);
    exit();
}

$stmt = mysqli_prepare($conn, 'SELECT product_name, price, stock FROM products WHERE product_id = ?');
mysqli_stmt_bind_param($stmt, 'i', $productId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$product = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$product) {
    set_flash('error', t('flash.cart.product_missing'));
    header('Location: index.php');
    exit();
}

$variants = get_product_variants($conn, $productId);
$sizePrices = [];
foreach ($variants as $sizeLabel => $variant) {
    $sizePrices[(string) $sizeLabel] = $variant['price'];
}
$colorOptions = get_product_colors($conn, $productId);

$sizeVal = null;
$colorVal = null;

if ($sizePrices !== []) {
    if ($selectedSize === '' || !array_key_exists($selectedSize, $sizePrices)) {
        set_flash('error', t('flash.cart.variant_required'));
        header('Location: ' . $redirectProduct);
        exit();
    }
    $sizeVal = $selectedSize;
} elseif ($selectedSize !== '') {
    $sizeVal = substr($selectedSize, 0, 20);
}

if ($colorOptions !== []) {
    if ($selectedColor === '' || !in_array($selectedColor, $colorOptions, true)) {
        set_flash('error', t('flash.cart.variant_required'));
        header('Location: ' . $redirectProduct);
        exit();
    }
    $colorVal = $selectedColor;
} elseif ($selectedColor !== '') {
    $colorVal = substr($selectedColor, 0, 50);
}

if ($variants !== [] && $sizeVal !== null && isset($variants[$sizeVal])) {
    $availableStock = (int) $variants[$sizeVal]['stock'];
} else {
    $availableStock = (int) $product['stock'];
}
if ($availableStock <= 0 || $quantity > $availableStock) {
    set_flash('error', t('flash.cart.stock_insufficient'));
    header('Location: ' . $redirectProduct);
    exit();
}

$cartId = get_or_create_cart_id($conn, $userId);

$stmt = mysqli_prepare(
    $conn,
    'SELECT cart_item_id, quantity, selected_size, selected_color FROM cart_items WHERE cart_id = ? AND product_id = ?'
);
mysqli_stmt_bind_param($stmt, 'ii', $cartId, $productId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$existing = null;
$productQtyInCart = 0;
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $rowSize = $row['selected_size'] ?? null;
    $rowColor = $row['selected_color'] ?? null;
    if ($variants !== []) {
        if ($rowSize === $sizeVal) {
            $productQtyInCart += (int) $row['quantity'];
        }
    } else {
        $productQtyInCart += (int) $row['quantity'];
    }
    if ($rowSize === $sizeVal && $rowColor === $colorVal) {
        $existing = $row;
    }
}
mysqli_stmt_close($stmt);

if ($productQtyInCart + $quantity > $availableStock) {
    set_flash('error', t('flash.cart.total_exceeds_stock', [':stock' => $availableStock]));
    header('Location: ' . $redirectProduct);
    exit();
}

if ($existing) {
    $newQty = (int) $existing['quantity'] + $quantity;
    $upd = mysqli_prepare($conn, 'UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');
    $cartItemId = (int) $existing['cart_item_id'];
    mysqli_stmt_bind_param($upd, 'ii', $newQty, $cartItemId);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
} else {
    $ins = mysqli_prepare(
        $conn,
        'INSERT INTO cart_items (cart_id, product_id, quantity, selected_size, selected_color) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($ins, 'iiiss', $cartId, $productId, $quantity, $sizeVal, $colorVal);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
}

set_flash('success', t('flash.cart.added', [':product' => $product['product_name']]));
header('Location: cart.php');
exit();
