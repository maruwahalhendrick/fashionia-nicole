<?php
declare(strict_types=1);

require_login('login.php');
$user = current_user();
if (($user['role'] ?? '') === 'admin') {
    header('Location: admin/reviews.php');
    exit();
}

$userId = (int) $user['user_id'];

$myReviews = [];
$rStmt = mysqli_prepare(
    $conn,
    'SELECT r.review_id, r.product_id, r.rating, r.fit_score, r.comment, r.created_at,
            p.product_name, p.image
     FROM product_reviews r
     JOIN products p ON r.product_id = p.product_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC, r.review_id DESC'
);
mysqli_stmt_bind_param($rStmt, 'i', $userId);
mysqli_stmt_execute($rStmt);
$rRes = mysqli_stmt_get_result($rStmt);
while ($rRes && ($row = mysqli_fetch_assoc($rRes))) {
    $myReviews[] = $row;
}
mysqli_stmt_close($rStmt);

$reviewedIds = array_map(static fn (array $r): int => (int) $r['product_id'], $myReviews);

$toReview = [];
$pStmt = mysqli_prepare(
    $conn,
    'SELECT p.product_id, p.product_name, p.image, MAX(o.order_id) AS last_order_id
     FROM orders o
     JOIN order_items oi ON o.order_id = oi.order_id
     JOIN products p ON oi.product_id = p.product_id
     WHERE o.user_id = ? AND o.order_status <> \'Cancelled\'
     GROUP BY p.product_id, p.product_name, p.image
     ORDER BY last_order_id DESC'
);
mysqli_stmt_bind_param($pStmt, 'i', $userId);
mysqli_stmt_execute($pStmt);
$pRes = mysqli_stmt_get_result($pStmt);
while ($pRes && ($row = mysqli_fetch_assoc($pRes))) {
    if (!in_array((int) $row['product_id'], $reviewedIds, true)) {
        $toReview[] = $row;
    }
}
mysqli_stmt_close($pStmt);

return [
    'my_reviews' => $myReviews,
    'to_review' => $toReview,
    'cart_count' => get_cart_count($conn, $userId),
    'flashes' => get_flashes(),
];
