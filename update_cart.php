<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit();
}

verify_csrf_or_redirect('cart.php');

$userId = (int) $_SESSION['user_id'];
$cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 0);

if ($cartItemId <= 0 || $quantity <= 0) {
    set_flash('error', t('flash.cart.invalid_qty'));
    header('Location: cart.php');
    exit();
}

$sql = 'SELECT ci.cart_id, ci.product_id, p.stock
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_item_id = ? AND c.user_id = ?';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $cartItemId, $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$item = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$item) {
    set_flash('error', t('flash.cart.item_not_found'));
    header('Location: cart.php');
    exit();
}

$otherQty = 0;
$sumStmt = mysqli_prepare($conn, 'SELECT COALESCE(SUM(quantity), 0) AS total FROM cart_items WHERE cart_id = ? AND product_id = ? AND cart_item_id <> ?');
$cartId = (int) $item['cart_id'];
$productId = (int) $item['product_id'];
mysqli_stmt_bind_param($sumStmt, 'iii', $cartId, $productId, $cartItemId);
mysqli_stmt_execute($sumStmt);
$sumRes = mysqli_stmt_get_result($sumStmt);
$sumRow = $sumRes ? mysqli_fetch_assoc($sumRes) : null;
mysqli_stmt_close($sumStmt);
$otherQty = (int) ($sumRow['total'] ?? 0);

if ($otherQty + $quantity > (int) $item['stock']) {
    header('Location: cart.php?error=stock');
    exit();
}

$upd = mysqli_prepare($conn, 'UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');
mysqli_stmt_bind_param($upd, 'ii', $quantity, $cartItemId);
mysqli_stmt_execute($upd);
mysqli_stmt_close($upd);

header('Location: cart.php?updated=1');
exit();
