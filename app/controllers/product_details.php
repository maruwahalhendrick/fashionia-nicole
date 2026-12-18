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
$colorImages = [];
$similarProducts = [];
if ($product) {
    $galleryImages = get_product_gallery($conn, (int) $product['product_id'], (string) ($product['image'] ?? ''));
    $variants = get_product_variants($conn, (int) $product['product_id']);
    foreach ($variants as $sizeLabel => $variant) {
        $sizePrices[(string) $sizeLabel] = $variant['price'];
    }
    $colorOptions = get_product_colors($conn, (int) $product['product_id']);
    $colorImages = get_product_color_images($conn, (int) $product['product_id']);
    $promotions = get_active_promotions($conn);
    if (!empty($sizePrices)) {
        $sizeDeals = get_product_size_deals($sizePrices, $promotions, (int) $product['product_id']);
        foreach ($sizeDeals as $sizeLabel => &$sizeDeal) {
            $sizeDeal['stock'] = (int) ($variants[(string) $sizeLabel]['stock'] ?? 0);
        }
        unset($sizeDeal);
    } else {
        $deal = best_product_promotion($promotions, (int) $product['product_id'], (float) $product['price']);
        $sizeDeals = [
            '' => [
                'original' => $deal['original'],
                'final' => $deal['final'],
                'saved' => $deal['saved'],
                'promotion_name' => $deal['promotion']['promotion_name'] ?? '',
                'stock' => (int) $product['stock'],
            ],
        ];
    }

    // Similar products from the same category.
    $simStmt = mysqli_prepare(
        $conn,
        'SELECT p.*, c.category_name,
                (SELECT COALESCE(SUM(oi.quantity), 0)
                 FROM order_items oi
                 JOIN orders o ON oi.order_id = o.order_id
                 WHERE oi.product_id = p.product_id AND o.order_status <> \'Cancelled\') AS sold_count
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.category_id
         WHERE p.category_id = ? AND p.product_id <> ?
         ORDER BY sold_count DESC, p.product_id DESC
         LIMIT 8'
    );
    if ($simStmt) {
        $prodId = (int) $product['product_id'];
        $catId = (int) $product['category_id'];
        mysqli_stmt_bind_param($simStmt, 'ii', $catId, $prodId);
        mysqli_stmt_execute($simStmt);
        $simRes = mysqli_stmt_get_result($simStmt);
        $simRows = [];
        while ($simRes && ($simRow = mysqli_fetch_assoc($simRes))) {
            $simRow['sold_count'] = (int) ($simRow['sold_count'] ?? 0);
            $simRow['colors'] = [];
            $simRows[] = $simRow;
        }
        mysqli_stmt_close($simStmt);
        $similarProducts = $simRows;
    }
}

$promotions = $promotions ?? get_active_promotions($conn);
if ($similarProducts !== []) {
    $simIds = array_map(static fn (array $p): int => (int) $p['product_id'], $similarProducts);
    $placeholders = implode(',', array_fill(0, count($simIds), '?'));
    $typesC = str_repeat('i', count($simIds));
    $cStmt = mysqli_prepare($conn, "SELECT product_id, color_name FROM product_colors WHERE product_id IN ($placeholders) ORDER BY color_id ASC");
    if ($cStmt) {
        mysqli_stmt_bind_param($cStmt, $typesC, ...$simIds);
        mysqli_stmt_execute($cStmt);
        $cRes = mysqli_stmt_get_result($cStmt);
        $colorMap = [];
        while ($cRes && ($cRow = mysqli_fetch_assoc($cRes))) {
            $colorMap[(int) $cRow['product_id']][] = (string) $cRow['color_name'];
        }
        mysqli_stmt_close($cStmt);
        foreach ($similarProducts as &$simRow) {
            $simRow['colors'] = $colorMap[(int) $simRow['product_id']] ?? [];
        }
        unset($simRow);
    }
    $similarProducts = decorate_products_with_pricing($similarProducts, $promotions);
}

$user = current_user();
$reviewSummary = $product ? get_product_reviews($conn, (int) $product['product_id']) : ['reviews' => [], 'count' => 0, 'avg_rating' => 0.0, 'fit' => ['small' => 0, 'true' => 0, 'large' => 0]];
$canReview = $product && $user && ($user['role'] ?? '') !== 'admin' && user_has_purchased_product($conn, (int) $user['user_id'], (int) $product['product_id']);

return [
    'product' => $product,
    'size_prices' => $sizePrices,
    'size_deals' => $sizeDeals,
    'color_options' => $colorOptions,
    'gallery_images' => $galleryImages,
    'color_images' => $colorImages,
    'similar_products' => array_slice($similarProducts, 0, 4),
    'cart_count' => get_cart_count($conn, $user ? $user['user_id'] : null),
    'wishlist_ids' => ($user && ($user['role'] ?? '') !== 'admin') ? get_user_wishlist_ids($conn, (int) $user['user_id']) : [],
    'review_summary' => $reviewSummary,
    'can_review' => $canReview,
    'flashes' => get_flashes(),
];
