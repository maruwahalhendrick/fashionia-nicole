<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$productId = (int) ($_POST['product_id'] ?? 0);
$fallbackRedirect = $productId > 0 ? ('product_details.php?id=' . $productId . '#reviews') : 'reviews.php';
verify_csrf_or_redirect($fallbackRedirect);

$user = current_user();
if (!$user || ($user['role'] ?? '') === 'admin') {
    header('Location: index.php');
    exit();
}

$userId = (int) $user['user_id'];
$rating = (int) ($_POST['rating'] ?? 0);
$fitScore = trim((string) ($_POST['fit_score'] ?? 'true'));
$comment = trim((string) ($_POST['comment'] ?? ''));

if ($productId <= 0 || $rating < 1 || $rating > 5 || !in_array($fitScore, ['small', 'true', 'large'], true) || $comment === '') {
    set_flash('error', t('flash.review.invalid'));
    header('Location: ' . $fallbackRedirect);
    exit();
}

if (!user_has_purchased_product($conn, $userId, $productId)) {
    set_flash('error', t('flash.review.not_purchased'));
    header('Location: ' . $fallbackRedirect);
    exit();
}

if (function_exists('mb_substr')) {
    $comment = mb_substr($comment, 0, 1000);
} else {
    $comment = substr($comment, 0, 1000);
}

$chk = mysqli_prepare($conn, 'SELECT review_id FROM product_reviews WHERE user_id = ? AND product_id = ?');
mysqli_stmt_bind_param($chk, 'ii', $userId, $productId);
mysqli_stmt_execute($chk);
$chkRes = mysqli_stmt_get_result($chk);
$existing = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
mysqli_stmt_close($chk);

if ($existing) {
    $revId = (int) $existing['review_id'];
    $upd = mysqli_prepare($conn, 'UPDATE product_reviews SET rating = ?, fit_score = ?, comment = ? WHERE review_id = ?');
    mysqli_stmt_bind_param($upd, 'issi', $rating, $fitScore, $comment, $revId);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
    set_flash('success', t('flash.review.updated'));
} else {
    $ins = mysqli_prepare($conn, 'INSERT INTO product_reviews (product_id, user_id, rating, fit_score, comment) VALUES (?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($ins, 'iiiss', $productId, $userId, $rating, $fitScore, $comment);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
    set_flash('success', t('flash.review.created'));
}

header('Location: ' . $fallbackRedirect);
exit();
