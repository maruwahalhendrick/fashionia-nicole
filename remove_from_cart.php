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

if ($cartItemId <= 0) {
    header('Location: cart.php');
    exit();
}

$sql = 'DELETE FROM cart_items
        WHERE cart_item_id = ?
          AND cart_id IN (SELECT cart_id FROM carts WHERE user_id = ?)';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $cartItemId, $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: cart.php?removed=1');
exit();
