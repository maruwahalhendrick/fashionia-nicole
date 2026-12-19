<?php
declare(strict_types=1);

$user = current_user();

$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search = trim((string) ($_GET['search'] ?? ''));
$gender = strtolower(trim((string) ($_GET['gender'] ?? '')));
if (!in_array($gender, ['women', 'men'], true)) {
    $gender = '';
}
$allowedSorts = ['newest', 'price_asc', 'price_desc', 'best_seller'];
$sort = (string) ($_GET['sort'] ?? '');
if (!in_array($sort, $allowedSorts, true)) {
    $sort = '';
}
$sizeFilter = trim((string) ($_GET['size'] ?? ''));
$colorFilter = trim((string) ($_GET['color'] ?? ''));
if (strlen($sizeFilter) > 50) {
    $sizeFilter = '';
}
if (strlen($colorFilter) > 50) {
    $colorFilter = '';
}
$minPrice = null;
if (isset($_GET['min_price']) && $_GET['min_price'] !== '' && is_numeric($_GET['min_price']) && (float) $_GET['min_price'] >= 0) {
    $minPrice = (float) $_GET['min_price'];
}
$maxPrice = null;
if (isset($_GET['max_price']) && $_GET['max_price'] !== '' && is_numeric($_GET['max_price']) && (float) $_GET['max_price'] >= 0) {
    $maxPrice = (float) $_GET['max_price'];
}
$today = date('Y-m-d');

$categories = [];
$catRes = mysqli_query($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
while ($catRes && ($row = mysqli_fetch_assoc($catRes))) {
    $categories[] = $row;
}

// Gender shortcuts map to the existing Women/Men category rows.
$genderCategoryId = 0;
if ($gender !== '') {
    foreach ($categories as $cat) {
        $name = strtolower(trim((string) $cat['category_name']));
        if (($gender === 'women' && $name === 'women') || ($gender === 'men' && $name === 'men')) {
            $genderCategoryId = (int) $cat['category_id'];
            break;
        }
    }
}
if ($categoryId === 0 && $genderCategoryId > 0) {
    $categoryId = $genderCategoryId;
}

$sql = 'SELECT p.*, c.category_name,
               (SELECT COALESCE(SUM(oi.quantity), 0)
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.order_id
                WHERE oi.product_id = p.product_id AND o.order_status <> \'Cancelled\') AS sold_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE 1=1';
$types = '';
$params = [];

if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $types .= 'i';
    $params[] = $categoryId;
}
if ($search !== '') {
    $sql .= ' AND (p.product_name LIKE ? OR p.description LIKE ?)';
    $types .= 'ss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($sizeFilter !== '') {
    $sql .= ' AND EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.product_id AND pv.size = ?)';
    $types .= 's';
    $params[] = $sizeFilter;
}
if ($colorFilter !== '') {
    $sql .= ' AND EXISTS (SELECT 1 FROM product_colors pc WHERE pc.product_id = p.product_id AND pc.color_name = ?)';
    $types .= 's';
    $params[] = $colorFilter;
}
if ($minPrice !== null) {
    $sql .= ' AND p.price >= ?';
    $types .= 'd';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $sql .= ' AND p.price <= ?';
    $types .= 'd';
    $params[] = $maxPrice;
}

if ($sort === 'newest') {
    $sql .= ' ORDER BY p.product_id DESC';
} elseif ($sort === 'price_asc') {
    $sql .= ' ORDER BY p.price ASC, p.product_id DESC';
} elseif ($sort === 'price_desc') {
    $sql .= ' ORDER BY p.price DESC, p.product_id DESC';
} elseif ($sort === 'best_seller') {
    $sql .= ' ORDER BY sold_count DESC, p.product_id DESC';
} else {
    $sql .= ' ORDER BY c.category_id ASC, p.product_id DESC';
}

$products = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$prodRes = mysqli_stmt_get_result($stmt);
while ($prodRes && ($row = mysqli_fetch_assoc($prodRes))) {
    $row['sold_count'] = (int) ($row['sold_count'] ?? 0);
    $row['colors'] = [];
    $products[] = $row;
}
mysqli_stmt_close($stmt);

// Attach color options in one query for swatches on product cards.
if ($products !== []) {
    $ids = array_map(static fn (array $p): int => (int) $p['product_id'], $products);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $typesC = str_repeat('i', count($ids));
    $cStmt = mysqli_prepare($conn, "SELECT product_id, color_name FROM product_colors WHERE product_id IN ($placeholders) ORDER BY color_id ASC");
    if ($cStmt) {
        mysqli_stmt_bind_param($cStmt, $typesC, ...$ids);
        mysqli_stmt_execute($cStmt);
        $cRes = mysqli_stmt_get_result($cStmt);
        $colorMap = [];
        while ($cRes && ($cRow = mysqli_fetch_assoc($cRes))) {
            $colorMap[(int) $cRow['product_id']][] = (string) $cRow['color_name'];
        }
        mysqli_stmt_close($cStmt);
        foreach ($products as &$prodRow) {
            $prodRow['colors'] = $colorMap[(int) $prodRow['product_id']] ?? [];
        }
        unset($prodRow);
    }
}

$promotions = get_active_promotions($conn);
$products = decorate_products_with_pricing($products, $promotions);

// Filter option values (distinct sizes with natural order, distinct colors).
$sizeOptions = [];
$sRes = mysqli_query($conn, 'SELECT DISTINCT size FROM product_variants');
while ($sRes && ($sRow = mysqli_fetch_assoc($sRes))) {
    $sizeOptions[] = (string) $sRow['size'];
}
$sizePriority = ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4, 'XXL' => 5, 'One Size' => 6, 'Medium' => 7, 'Large' => 8, 'Small' => 9];
usort($sizeOptions, static function (string $a, string $b) use ($sizePriority): int {
    $pa = $sizePriority[$a] ?? (is_numeric($a) ? 100 + (int) $a : 200);
    $pb = $sizePriority[$b] ?? (is_numeric($b) ? 100 + (int) $b : 200);
    return $pa <=> $pb ?: strcmp($a, $b);
});
$colorOptions = [];
$colRes = mysqli_query($conn, 'SELECT DISTINCT color_name FROM product_colors ORDER BY color_name ASC');
while ($colRes && ($colRow = mysqli_fetch_assoc($colRes))) {
    $colorOptions[] = (string) $colRow['color_name'];
}

$sections = [];
$sectionIndex = [];
foreach ($products as $product) {
    $cid = (int) ($product['category_id'] ?? 0);
    if (!isset($sectionIndex[$cid])) {
        $sectionIndex[$cid] = count($sections);
        $sections[] = [
            'category_id' => $cid,
            'category_name' => (string) ($product['category_name'] ?? ''),
            'products' => [],
        ];
    }
    $sections[$sectionIndex[$cid]]['products'][] = $product;
}

return [
    'categories' => $categories,
    'products' => $products,
    'sections' => $sections,
    'promotions' => $promotions,
    'filter_options' => [
        'sizes' => $sizeOptions,
        'colors' => $colorOptions,
    ],
    'cart_count' => get_cart_count($conn, $user ? (int) $user['user_id'] : null),
    'wishlist_ids' => ($user && ($user['role'] ?? '') !== 'admin') ? get_user_wishlist_ids($conn, (int) $user['user_id']) : [],
    'filters' => [
        'category' => $categoryId,
        'search' => $search,
        'gender' => $gender,
        'sort' => $sort,
        'size' => $sizeFilter,
        'color' => $colorFilter,
        'min_price' => $minPrice,
        'max_price' => $maxPrice,
    ],
    'flashes' => get_flashes(),
];
