<?php
declare(strict_types=1);

require_admin('login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('reviews.php');
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $reviewId = (int) ($_POST['review_id'] ?? 0);
        if ($reviewId > 0) {
            $del = mysqli_prepare($conn, 'DELETE FROM product_reviews WHERE review_id = ?');
            mysqli_stmt_bind_param($del, 'i', $reviewId);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            set_flash('success', t('flash.review.deleted'));
        }
    }
    header('Location: reviews.php');
    exit();
}

$reviews = [];
$res = mysqli_query(
    $conn,
    'SELECT r.review_id, r.product_id, r.rating, r.fit_score, r.comment, r.created_at,
            p.product_name, u.full_name, u.email
     FROM product_reviews r
     JOIN products p ON r.product_id = p.product_id
     JOIN users u ON r.user_id = u.user_id
     ORDER BY r.created_at DESC, r.review_id DESC'
);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $reviews[] = $row;
}

return [
    'reviews' => $reviews,
    'flashes' => get_flashes(),
];
