<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');
$user = current_user();
$isJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
    || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'fetch';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: wishlist.php');
    exit();
}

if (($user['role'] ?? '') === 'admin') {
    if ($isJson) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'forbidden']);
        exit();
    }
    header('Location: index.php');
    exit();
}

if (!verify_csrf()) {
    if ($isJson) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'csrf']);
        exit();
    }
    set_flash('error', t('flash.csrf'));
    header('Location: wishlist.php');
    exit();
}

$userId = (int) $user['user_id'];
$productId = (int) ($_POST['product_id'] ?? 0);
if ($productId <= 0) {
    if ($isJson) {
        http_response_code(400);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'invalid_product']);
        exit();
    }
    header('Location: wishlist.php');
    exit();
}

// Ensure product exists
$pStmt = mysqli_prepare($conn, 'SELECT product_id FROM products WHERE product_id = ?');
mysqli_stmt_bind_param($pStmt, 'i', $productId);
mysqli_stmt_execute($pStmt);
$pRes = mysqli_stmt_get_result($pStmt);
$exists = (bool) ($pRes && mysqli_fetch_assoc($pRes));
mysqli_stmt_close($pStmt);

if (!$exists) {
    if ($isJson) {
        http_response_code(404);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'not_found']);
        exit();
    }
    header('Location: wishlist.php');
    exit();
}

$chk = mysqli_prepare($conn, 'SELECT wishlist_id FROM wishlists WHERE user_id = ? AND product_id = ?');
mysqli_stmt_bind_param($chk, 'ii', $userId, $productId);
mysqli_stmt_execute($chk);
$chkRes = mysqli_stmt_get_result($chk);
$row = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
mysqli_stmt_close($chk);

$saved = false;
if ($row) {
    $del = mysqli_prepare($conn, 'DELETE FROM wishlists WHERE user_id = ? AND product_id = ?');
    mysqli_stmt_bind_param($del, 'ii', $userId, $productId);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);
    $saved = false;
} else {
    $ins = mysqli_prepare($conn, 'INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)');
    mysqli_stmt_bind_param($ins, 'ii', $userId, $productId);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
    $saved = true;
}

$count = count(get_user_wishlist_ids($conn, $userId));

if ($isJson) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => true, 'saved' => $saved, 'product_id' => $productId, 'count' => $count]);
    exit();
}

set_flash('success', $saved ? t('flash.wishlist.added') : t('flash.wishlist.removed'));
$redirect = (string) ($_POST['redirect'] ?? 'wishlist.php');
if (!preg_match('/^[a-zA-Z0-9_.-]+(\?[a-zA-Z0-9_=&%-]*)?$/', $redirect)) {
    $redirect = 'wishlist.php';
}
header('Location: ' . $redirect);
exit();
