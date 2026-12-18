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

$sizePrices = [];
$colorOptions = [];
$sizeDeals = [];
$galleryImages = [];
if ($product) {
    $galleryImages = get_product_gallery($conn, (int) $product['product_id'], (string) ($product['image'] ?? ''));
    $sizePrices = get_product_size_prices($conn, (int) $product['product_id']);
    $colorOptions = get_product_colors($conn, (int) $product['product_id']);
    $promotions = get_active_promotions($conn);
    if (!empty($sizePrices)) {
        $sizeDeals = get_product_size_deals($sizePrices, $promotions, (int) $product['product_id']);
    } else {
        $deal = best_product_promotion($promotions, (int) $product['product_id'], (float) $product['price']);
        $sizeDeals = [
            '' => [
                'original' => $deal['original'],
                'final' => $deal['final'],
                'saved' => $deal['saved'],
                'promotion_name' => $deal['promotion']['promotion_name'] ?? '',
            ],
        ];
    }
}

$user = current_user();

return [
    'product' => $product,
    'size_prices' => $sizePrices,
    'size_deals' => $sizeDeals,
    'color_options' => $colorOptions,
    'gallery_images' => $galleryImages,
    'cart_count' => get_cart_count($conn, $user ? $user['user_id'] : null),
    'flashes' => get_flashes(),
];
