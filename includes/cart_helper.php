<?php
declare(strict_types=1);

function get_cart_count($conn, ?int $userId): int {
    if (!$userId || $userId <= 0) {
        return 0;
    }
    $stmt = mysqli_prepare(
        $conn,
        'SELECT COALESCE(SUM(ci.quantity), 0) AS total_qty
         FROM cart_items ci
         JOIN carts c ON ci.cart_id = c.cart_id
         WHERE c.user_id = ?'
    );
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return (int) ($row['total_qty'] ?? 0);
}

function get_or_create_cart_id($conn, int $userId): int {
    $stmt = mysqli_prepare($conn, 'SELECT cart_id FROM carts WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $cart = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if ($cart) {
        return (int) $cart['cart_id'];
    }

    $ins = mysqli_prepare($conn, 'INSERT INTO carts (user_id) VALUES (?)');
    mysqli_stmt_bind_param($ins, 'i', $userId);
    mysqli_stmt_execute($ins);
    $cartId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($ins);
    return $cartId;
}
