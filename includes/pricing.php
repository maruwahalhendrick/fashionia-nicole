<?php
declare(strict_types=1);

/**
 * Product pricing helpers: size prices, colors, and active promotions.
 */

function get_active_promotions($conn): array
{
    $today = date('Y-m-d');
    $promotions = [];
    $stmt = mysqli_prepare(
        $conn,
        "SELECT promotion_id, product_id, promotion_name, description, discount_type, discount_value, start_date, end_date
         FROM promotions
         WHERE status = 'active' AND start_date <= ? AND end_date >= ?
         ORDER BY promotion_id DESC"
    );
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'ss', $today, $today);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $promotions[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $promotions;
}

function promotion_discounted_price(float $price, array $promotion): float
{
    $value = (float) ($promotion['discount_value'] ?? 0);
    if (($promotion['discount_type'] ?? '') === 'percentage') {
        $final = $price * (1 - min(100.0, max(0.0, $value)) / 100);
    } else {
        $final = $price - max(0.0, $value);
    }
    return round(max(0.0, $final), 2);
}

/**
 * Return the best active promotion for a product and the discounted price.
 *
 * @return array{original: float, final: float, saved: float, promotion: array|null}
 */
function best_product_promotion(array $promotions, int $productId, float $price): array
{
    $best = [
        'original' => $price,
        'final' => $price,
        'saved' => 0.0,
        'promotion' => null,
    ];
    if ($price <= 0) {
        return $best;
    }
    foreach ($promotions as $promotion) {
        $target = $promotion['product_id'] ?? null;
        if ($target !== null && $target !== '' && (int) $target !== $productId) {
            continue;
        }
        $final = promotion_discounted_price($price, $promotion);
        if ($final < $best['final']) {
            $best['final'] = $final;
            $best['saved'] = round($price - $final, 2);
            $best['promotion'] = $promotion;
        }
    }
    return $best;
}

/**
 * Add sale_price / has_discount / promotion_name fields to product rows.
 */
function decorate_products_with_pricing(array $products, array $promotions): array
{
    foreach ($products as $index => $product) {
        $price = (float) ($product['price'] ?? 0);
        $deal = best_product_promotion($promotions, (int) ($product['product_id'] ?? 0), $price);
        $products[$index]['sale_price'] = $deal['final'];
        $products[$index]['has_discount'] = $deal['promotion'] !== null && $deal['final'] < $price;
        $products[$index]['promotion_name'] = $deal['promotion']['promotion_name'] ?? '';
    }
    return $products;
}

/**
 * @return array<string, float> size => price
 */
function get_product_size_prices($conn, int $productId): array
{
    $prices = [];
    $stmt = mysqli_prepare($conn, 'SELECT size, price FROM product_variants WHERE product_id = ? ORDER BY variant_id ASC');
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $prices[(string) $row['size']] = (float) $row['price'];
    }
    mysqli_stmt_close($stmt);
    return $prices;
}

/**
 * Per-size price and stock for a product.
 *
 * @return array<string, array{price: float, stock: int}>
 */
function get_product_variants($conn, int $productId): array
{
    $variants = [];
    $stmt = mysqli_prepare($conn, 'SELECT size, price, stock FROM product_variants WHERE product_id = ? ORDER BY variant_id ASC');
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $variants[(string) $row['size']] = [
            'price' => (float) $row['price'],
            'stock' => (int) ($row['stock'] ?? 0),
        ];
    }
    mysqli_stmt_close($stmt);
    return $variants;
}

/**
 * Recalculate products.stock as the sum of all size variant stock.
 */
function sync_product_total_stock($conn, int $productId): void
{
    $stmt = mysqli_prepare($conn, 'UPDATE products SET stock = COALESCE((SELECT SUM(stock) FROM product_variants WHERE product_id = ?), 0) WHERE product_id = ?');
    if (!$stmt) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'ii', $productId, $productId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * @return string[]
 */
function get_product_colors($conn, int $productId): array
{
    $colors = [];
    $stmt = mysqli_prepare($conn, 'SELECT color_name FROM product_colors WHERE product_id = ? ORDER BY color_id ASC');
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $colors[] = (string) $row['color_name'];
    }
    mysqli_stmt_close($stmt);
    return $colors;
}

/**
 * Price map for product details, including promotion per size.
 *
 * @return array<string, array{original: float, final: float, saved: float, promotion_name: string}>
 */
function get_product_size_deals(array $sizePrices, array $promotions, int $productId): array
{
    $deals = [];
    foreach ($sizePrices as $size => $price) {
        $deal = best_product_promotion($promotions, $productId, $price);
        $deals[$size] = [
            'original' => $deal['original'],
            'final' => $deal['final'],
            'saved' => $deal['saved'],
            'promotion_name' => $deal['promotion']['promotion_name'] ?? '',
        ];
    }
    return $deals;
}

/**
 * Gallery image names for a product: main image first, then extra product_images.
 *
 * @return string[]
 */
function get_product_gallery($conn, int $productId, string $mainImage = ''): array
{
    $images = [];
    if ($mainImage !== '') {
        $images[] = $mainImage;
    }
    $stmt = mysqli_prepare($conn, 'SELECT image_name FROM product_images WHERE product_id = ? ORDER BY image_id ASC');
    if (!$stmt) {
        return $images;
    }
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $name = (string) ($row['image_name'] ?? '');
        if ($name !== '' && !in_array($name, $images, true)) {
            $images[] = $name;
        }
    }
    mysqli_stmt_close($stmt);
    return $images;
}

/**
 * Map of color_name => ordered gallery image filenames for a product.
 *
 * @return array<string, string[]>
 */
function get_product_color_images($conn, int $productId): array
{
    $map = [];
    $stmt = mysqli_prepare(
        $conn,
        'SELECT color_name, image_name
         FROM product_color_images
         WHERE product_id = ?
         ORDER BY sort_order ASC, color_image_id ASC'
    );
    if (!$stmt) {
        return $map;
    }
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $color = (string) ($row['color_name'] ?? '');
        $img = (string) ($row['image_name'] ?? '');
        if ($color === '' || $img === '') {
            continue;
        }
        $map[$color] = $map[$color] ?? [];
        if (!in_array($img, $map[$color], true)) {
            $map[$color][] = $img;
        }
    }
    mysqli_stmt_close($stmt);
    return $map;
}

/**
 * Product IDs saved in a customer's wishlist.
 *
 * @return int[]
 */
function get_user_wishlist_ids($conn, ?int $userId): array
{
    if ($userId === null || $userId <= 0) {
        return [];
    }
    $ids = [];
    $stmt = mysqli_prepare($conn, 'SELECT product_id FROM wishlists WHERE user_id = ? ORDER BY wishlist_id DESC');
    if (!$stmt) {
        return $ids;
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $ids[] = (int) $row['product_id'];
    }
    mysqli_stmt_close($stmt);
    return $ids;
}

/**
 * Resolve the primary thumbnail for a (product_id, selected_color) pair with fallback.
 */
function get_product_color_thumbnail($conn, int $productId, ?string $colorName, string $fallbackImage = ''): string
{
    $color = trim((string) $colorName);
    if ($productId > 0 && $color !== '') {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT image_name
             FROM product_color_images
             WHERE product_id = ? AND color_name = ?
             ORDER BY sort_order ASC, color_image_id ASC
             LIMIT 1'
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'is', $productId, $color);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if ($row && !empty($row['image_name'])) {
                return (string) $row['image_name'];
            }
        }
    }
    return $fallbackImage;
}
