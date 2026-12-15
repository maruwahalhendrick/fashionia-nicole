<?php
declare(strict_types=1);

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = null;

if ($productId > 0) {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT p.*, c.category_name
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.category_id
         WHERE p.product_id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        $product = mysqli_fetch_assoc($res) ?: null;
    }
    mysqli_stmt_close($stmt);
}

$user = current_user();

return [
    'product' => $product,
    'cart_count' => get_cart_count($conn, $user ? $user['user_id'] : null),
    'flashes' => get_flashes(),
];
