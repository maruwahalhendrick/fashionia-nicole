<?php
declare(strict_types=1);

require_admin('login.php');

$handleImageUpload = static function (array $file): array {
    if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => null];
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => t('flash.product.upload_failed')];
    }
    if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'filename' => null, 'error' => t('flash.product.image_size')];
    }
    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return ['ok' => false, 'filename' => null, 'error' => t('flash.product.upload_missing')];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpName) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
    } elseif (function_exists('getimagesize')) {
        $imgInfo = @getimagesize($tmpName);
        $mime = is_array($imgInfo) ? (string) ($imgInfo['mime'] ?? '') : '';
    }

    $extMap = [
        'image/jpeg' => 'jpeg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => t('flash.product.image_format')];
    }

    $filename = 'prod_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
    $dest = APP_ROOT . '/img/' . $filename;
    $moved = is_uploaded_file($tmpName) ? move_uploaded_file($tmpName, $dest) : rename($tmpName, $dest);
    if (!$moved) {
        return ['ok' => false, 'filename' => null, 'error' => t('flash.product.image_save')];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
};

$isIdLang = static fn (): bool => function_exists('current_lang') && current_lang() === 'id';
$saveProductFormState = static function (string $formKey, array $post, array $errors): void {
    $old = [
        'product_name' => (string) ($post['product_name'] ?? ''),
        'category_id' => (string) ($post['category_id'] ?? ''),
        'price' => (string) ($post['price'] ?? ''),
        'cost_price' => (string) ($post['cost_price'] ?? '0'),
        'stock' => (string) ($post['stock'] ?? '0'),
        'description' => (string) ($post['description'] ?? ''),
        'colors' => (string) ($post['colors'] ?? ''),
        'variant_price' => is_array($post['variant_price'] ?? null) ? $post['variant_price'] : [],
        'variant_stock' => is_array($post['variant_stock'] ?? null) ? $post['variant_stock'] : [],
    ];
    $_SESSION['admin_product_form_old'][$formKey] = $old;
    $_SESSION['admin_product_form_errors'][$formKey] = $errors;
};
$clearProductFormState = static function (string $formKey): void {
    unset($_SESSION['admin_product_form_old'][$formKey], $_SESSION['admin_product_form_errors'][$formKey]);
};
$markProductFormSaved = static function (string $formKey): void {
    $_SESSION['admin_product_form_saved'][$formKey] = true;
};
$formatMinPriceText = static function (float $costPrice): string {
    return 'Rp ' . number_format(ceil($costPrice * 1.05), 0, ',', '.');
};
$parseMoneyInput = static function (mixed $raw): ?float {
    if (is_int($raw) || is_float($raw)) {
        return (float) $raw;
    }
    $value = trim((string) ($raw ?? ''));
    if ($value === '') {
        return null;
    }
    $value = preg_replace('/^Rp\s*/i', '', $value) ?? $value;
    $value = str_replace(' ', '', $value);
    if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $value)) {
        $value = str_replace('.', '', $value);
    } elseif (preg_match('/^-?\d+,\d{1,2}$/', $value)) {
        $value = str_replace(',', '.', $value);
    }
    return is_numeric($value) ? (float) $value : null;
};

$meetsMinimumMargin = static function (float $price, float $costPrice): bool {
    if ($costPrice <= 0.0) {
        return $price > 0.0;
    }
    $minimumPrice = $costPrice * 1.05;
    return $price > $costPrice && $price + 0.0001 >= $minimumPrice;
};

$sizeLabels = ['S', 'M', 'L', 'XL'];
$parseSizePrices = static function (array $post, float $fallbackPrice, array $fallbackLabels = []) use ($sizeLabels, $parseMoneyInput): array {
    $prices = [];
    $posted = $post['variant_price'] ?? [];
    $labels = [];
    if (is_array($posted)) {
        foreach (array_keys($posted) as $label) {
            $label = trim((string) $label);
            if ($label !== '' && strlen($label) <= 20) {
                $labels[] = $label;
            }
        }
    }
    if ($labels === []) {
        $labels = $fallbackLabels !== [] ? $fallbackLabels : $sizeLabels;
    }
    foreach (array_unique($labels) as $size) {
        $raw = is_array($posted) ? ($posted[$size] ?? '') : '';
        $postedPrice = $parseMoneyInput($raw);
        $value = $postedPrice !== null && $postedPrice > 0 ? $postedPrice : $fallbackPrice;
        $prices[$size] = round($value, 2);
    }
    return $prices;
};
$parseSizeStocks = static function (array $post, array $sizes, array $fallbackStocks = []): ?array {
    $stocks = [];
    $posted = $post['variant_stock'] ?? [];
    foreach ($sizes as $size) {
        $raw = is_array($posted) ? ($posted[$size] ?? null) : null;
        if ($raw === null || trim((string) $raw) === '') {
            $stocks[$size] = max(0, (int) ($fallbackStocks[$size] ?? 0));
            continue;
        }
        $raw = trim((string) $raw);
        if (!preg_match('/^\d+$/', $raw)) {
            return null;
        }
        $stocks[$size] = (int) $raw;
    }
    return $stocks;
};
$parseColors = static function (string $raw): array {
    $colors = [];
    foreach (explode(',', $raw) as $color) {
        $color = trim($color);
        if ($color !== '' && !in_array($color, $colors, true)) {
            $colors[] = substr($color, 0, 50);
        }
    }
    return array_slice($colors, 0, 20);
};
$normalizeUploads = static function (array $files): array {
    $out = [];
    if (!isset($files['name'])) {
        return $out;
    }
    if (!is_array($files['name'])) {
        return [$files];
    }
    foreach ($files['name'] as $i => $name) {
        $out[] = [
            'name' => $name,
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$i] ?? 0,
        ];
    }
    return $out;
};
$saveGalleryUploads = static function ($conn, int $productId, array $files) use ($normalizeUploads, $handleImageUpload): ?string {
    $error = null;
    $ins = mysqli_prepare($conn, 'INSERT INTO product_images (product_id, image_name) VALUES (?, ?)');
    foreach ($normalizeUploads($files) as $file) {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $upload = $handleImageUpload($file);
        if (!$upload['ok']) {
            $error = (string) $upload['error'];
            continue;
        }
        if ($upload['filename'] !== null) {
            $name = (string) $upload['filename'];
            mysqli_stmt_bind_param($ins, 'is', $productId, $name);
            mysqli_stmt_execute($ins);
        }
    }
    mysqli_stmt_close($ins);
    return $error;
};
$saveInlineColorUploads = static function ($conn, int $productId, array $files) use ($handleImageUpload): ?string {
    if (!isset($files['name']) || !is_array($files['name'])) {
        return null;
    }
    $error = null;
    $ins = mysqli_prepare($conn, 'INSERT INTO product_color_images (product_id, color_name, image_name, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($files['name'] as $rawColor => $names) {
        $colorName = substr(trim((string) $rawColor), 0, 50);
        if ($colorName === '') {
            continue;
        }
        $nameList = is_array($names) ? $names : [$names];
        $typeList = is_array($files['type'][$rawColor] ?? null) ? $files['type'][$rawColor] : [$files['type'][$rawColor] ?? ''];
        $tmpList = is_array($files['tmp_name'][$rawColor] ?? null) ? $files['tmp_name'][$rawColor] : [$files['tmp_name'][$rawColor] ?? ''];
        $errList = is_array($files['error'][$rawColor] ?? null) ? $files['error'][$rawColor] : [$files['error'][$rawColor] ?? UPLOAD_ERR_NO_FILE];
        $sizeList = is_array($files['size'][$rawColor] ?? null) ? $files['size'][$rawColor] : [$files['size'][$rawColor] ?? 0];

        $maxStmt = mysqli_prepare($conn, 'SELECT COALESCE(MAX(sort_order), 0) AS max_sort FROM product_color_images WHERE product_id = ? AND color_name = ?');
        mysqli_stmt_bind_param($maxStmt, 'is', $productId, $colorName);
        mysqli_stmt_execute($maxStmt);
        $maxRes = mysqli_stmt_get_result($maxStmt);
        $maxRow = $maxRes ? mysqli_fetch_assoc($maxRes) : null;
        mysqli_stmt_close($maxStmt);
        $nextSort = (int) ($maxRow['max_sort'] ?? 0);

        foreach ($nameList as $i => $fileName) {
            $fileErr = (int) ($errList[$i] ?? UPLOAD_ERR_NO_FILE);
            if ($fileErr === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $upload = $handleImageUpload([
                'name' => $fileName,
                'type' => $typeList[$i] ?? '',
                'tmp_name' => $tmpList[$i] ?? '',
                'error' => $fileErr,
                'size' => $sizeList[$i] ?? 0,
            ]);
            if (!$upload['ok']) {
                $error = (string) $upload['error'];
                continue;
            }
            if ($upload['filename'] !== null) {
                $nextSort++;
                $imgName = (string) $upload['filename'];
                mysqli_stmt_bind_param($ins, 'issi', $productId, $colorName, $imgName, $nextSort);
                mysqli_stmt_execute($ins);
            }
        }
    }
    mysqli_stmt_close($ins);
    return $error;
};
$deleteGalleryImages = static function ($conn, int $productId, array $imageIds): void {
    $ids = array_values(array_unique(array_filter(array_map('intval', $imageIds), static fn (int $id): bool => $id > 0)));
    if ($ids === []) {
        return;
    }
    $del = mysqli_prepare($conn, 'DELETE FROM product_images WHERE product_id = ? AND image_id = ?');
    foreach ($ids as $imageId) {
        mysqli_stmt_bind_param($del, 'ii', $productId, $imageId);
        mysqli_stmt_execute($del);
    }
    mysqli_stmt_close($del);
};
$saveVariantsAndColors = static function ($conn, int $productId, array $sizePrices, array $sizeStocks, array $colors): void {
    $delV = mysqli_prepare($conn, 'DELETE FROM product_variants WHERE product_id = ?');
    mysqli_stmt_bind_param($delV, 'i', $productId);
    mysqli_stmt_execute($delV);
    mysqli_stmt_close($delV);

    $insV = mysqli_prepare($conn, 'INSERT INTO product_variants (product_id, size, price, stock) VALUES (?, ?, ?, ?)');
    foreach ($sizePrices as $size => $price) {
        $sizeStock = max(0, (int) ($sizeStocks[$size] ?? 0));
        mysqli_stmt_bind_param($insV, 'isdi', $productId, $size, $price, $sizeStock);
        mysqli_stmt_execute($insV);
    }
    mysqli_stmt_close($insV);
    sync_product_total_stock($conn, $productId);

    $delC = mysqli_prepare($conn, 'DELETE FROM product_colors WHERE product_id = ?');
    mysqli_stmt_bind_param($delC, 'i', $productId);
    mysqli_stmt_execute($delC);
    mysqli_stmt_close($delC);

    $insC = mysqli_prepare($conn, 'INSERT INTO product_colors (product_id, color_name) VALUES (?, ?)');
    foreach ($colors as $color) {
        mysqli_stmt_bind_param($insC, 'is', $productId, $color);
        mysqli_stmt_execute($insC);
    }
    mysqli_stmt_close($insC);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('products.php');

    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'create') {
        $formKey = 'create';
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['product_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $basePrice = $parseMoneyInput($_POST['price'] ?? null);
        $basePrice = $basePrice ?? -1.0;
        $rawCostInput = trim((string) ($_POST['cost_price'] ?? ''));
        $costPrice = $rawCostInput === '' ? 0.0 : ($parseMoneyInput($rawCostInput) ?? -1.0);
        $sizePrices = $parseSizePrices($_POST, max(0.0, $basePrice));
        $sizeStocks = $parseSizeStocks($_POST, array_keys($sizePrices), []);
        $colors = $parseColors((string) ($_POST['colors'] ?? ''));
        $price = min($sizePrices);
        $formErrors = [];
        $idMode = $isIdLang();
        $minPriceLabel = $formatMinPriceText(max(0.0, $costPrice));

        if ($name === '') {
            $formErrors['product_name'] = $idMode ? 'Nama produk wajib diisi.' : 'Product name is required.';
        }
        if ($categoryId <= 0) {
            $formErrors['category_id'] = $idMode ? 'Pilih kategori produk.' : 'Please select a product category.';
        }
        if ($costPrice < 0) {
            $formErrors['cost_price'] = $idMode ? 'HPP tidak boleh negatif.' : 'Cost price cannot be negative.';
        }
        if ($basePrice <= 0) {
            $formErrors['price'] = $idMode ? 'Harga jual harus lebih dari 0.' : 'Selling price must be greater than 0.';
        } elseif ($costPrice >= 0 && !$meetsMinimumMargin($basePrice, $costPrice)) {
            $formErrors['price'] = $idMode
                ? 'Harga jual minimal ' . $minPriceLabel . ' (margin minimal 5% di atas HPP).'
                : 'Selling price must be at least ' . $minPriceLabel . ' (minimum 5% above cost price).';
        }
        $marginsOk = $meetsMinimumMargin($price, max(0.0, $costPrice));
        foreach ($sizePrices as $sizeLabel => $sizePrice) {
            if ($costPrice >= 0 && !$meetsMinimumMargin($sizePrice, $costPrice)) {
                $marginsOk = false;
                $formErrors['variant_price'][$sizeLabel] = $idMode
                    ? 'Minimal ' . $minPriceLabel . ' (HPP + 5%).'
                    : 'Minimum ' . $minPriceLabel . ' (cost + 5%).';
            }
        }
        if ($sizeStocks === null) {
            $postedStocks = is_array($_POST['variant_stock'] ?? null) ? $_POST['variant_stock'] : [];
            foreach (array_keys($sizePrices) as $sizeLabel) {
                $rawStock = trim((string) ($postedStocks[$sizeLabel] ?? ''));
                if ($rawStock !== '' && !preg_match('/^\d+$/', $rawStock)) {
                    $formErrors['variant_stock'][$sizeLabel] = $idMode ? 'Harus bilangan bulat >= 0.' : 'Must be a whole number >= 0.';
                }
            }
            $formErrors['stock'] = $idMode ? 'Stok varian tidak valid.' : 'Variant stock value is invalid.';
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', t('flash.product.invalid_stock'));
            header('Location: products.php');
            exit();
        }
        $stock = array_sum($sizeStocks);
        if ($stock < 1) {
            $formErrors['stock'] = $idMode
                ? 'Minimal 1 varian harus memiliki stok minimal 1 unit.'
                : 'At least 1 variant must have stock of at least 1 unit.';
        }

        if ($name === '' || $categoryId <= 0 || $basePrice < 0 || $costPrice < 0) {
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', t('flash.product.invalid_create'));
        } elseif (!$marginsOk || isset($formErrors['price'])) {
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', t('flash.product.margin_invalid'));
        } elseif ($stock < 1) {
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', $formErrors['stock']);
        } else {
            $upload = $handleImageUpload($_FILES['image'] ?? []);
            if (!$upload['ok']) {
                $formErrors['image'] = (string) $upload['error'];
                $saveProductFormState($formKey, $_POST, $formErrors);
                set_flash('error', (string) $upload['error']);
            } else {
                $image = ($upload['filename'] !== null && $upload['filename'] !== '') ? (string) $upload['filename'] : 'placeholder-product.svg';
                $stmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO products (category_id, product_name, description, price, cost_price, stock, image)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param($stmt, 'issddis', $categoryId, $name, $desc, $price, $costPrice, $stock, $image);
                if (mysqli_stmt_execute($stmt)) {
                    $newProductId = (int) mysqli_insert_id($conn);
                    $saveVariantsAndColors($conn, $newProductId, $sizePrices, $sizeStocks, $colors);
                    $galleryError = $saveGalleryUploads($conn, $newProductId, $_FILES['gallery_images'] ?? []);
                    $colorImgError = $saveInlineColorUploads($conn, $newProductId, $_FILES['inline_color_images'] ?? []);
                    if ($galleryError === null && $colorImgError !== null) {
                        $galleryError = $colorImgError;
                    }
                    $clearProductFormState($formKey);
                    $markProductFormSaved($formKey);
                    if ($galleryError !== null) {
                        set_flash('error', $galleryError);
                    } else {
                        set_flash('success', t('flash.product.created', [':name' => $name]));
                    }
                } else {
                    $saveProductFormState($formKey, $_POST, $formErrors);
                    set_flash('error', t('flash.product.failed_create'));
                }
                mysqli_stmt_close($stmt);
            }
        }
        header('Location: products.php');
        exit();
    }

    if ($action === 'update') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $formKey = $productId > 0 ? 'edit:' . $productId : 'create';
        $editRedirect = $productId > 0 ? 'products.php?edit=' . $productId : 'products.php';
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['product_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $basePrice = $parseMoneyInput($_POST['price'] ?? null);
        $basePrice = $basePrice ?? -1.0;
        $rawCostInput = trim((string) ($_POST['cost_price'] ?? ''));
        $costPrice = $rawCostInput === '' ? 0.0 : ($parseMoneyInput($rawCostInput) ?? -1.0);
        $existingVariants = $productId > 0 ? get_product_variants($conn, $productId) : [];
        $existingSizeLabels = array_keys($existingVariants);
        $existingSizeStocks = array_map(static fn (array $v): int => (int) $v['stock'], $existingVariants);
        $sizePrices = $parseSizePrices($_POST, max(0.0, $basePrice), $existingSizeLabels);
        $sizeStocks = $parseSizeStocks($_POST, array_keys($sizePrices), $existingSizeStocks);
        $colors = $parseColors((string) ($_POST['colors'] ?? ''));
        $price = min($sizePrices);
        $formErrors = [];
        $idMode = $isIdLang();
        $minPriceLabel = $formatMinPriceText(max(0.0, $costPrice));

        if ($name === '') {
            $formErrors['product_name'] = $idMode ? 'Nama produk wajib diisi.' : 'Product name is required.';
        }
        if ($categoryId <= 0) {
            $formErrors['category_id'] = $idMode ? 'Pilih kategori produk.' : 'Please select a product category.';
        }
        if ($costPrice < 0) {
            $formErrors['cost_price'] = $idMode ? 'HPP tidak boleh negatif.' : 'Cost price cannot be negative.';
        }
        if ($basePrice <= 0) {
            $formErrors['price'] = $idMode ? 'Harga jual harus lebih dari 0.' : 'Selling price must be greater than 0.';
        } elseif ($costPrice >= 0 && !$meetsMinimumMargin($basePrice, $costPrice)) {
            $formErrors['price'] = $idMode
                ? 'Harga jual minimal ' . $minPriceLabel . ' (margin minimal 5% di atas HPP).'
                : 'Selling price must be at least ' . $minPriceLabel . ' (minimum 5% above cost price).';
        }
        $marginsOk = $meetsMinimumMargin($price, max(0.0, $costPrice));
        foreach ($sizePrices as $sizeLabel => $sizePrice) {
            if ($costPrice >= 0 && !$meetsMinimumMargin($sizePrice, $costPrice)) {
                $marginsOk = false;
                $formErrors['variant_price'][$sizeLabel] = $idMode
                    ? 'Minimal ' . $minPriceLabel . ' (HPP + 5%).'
                    : 'Minimum ' . $minPriceLabel . ' (cost + 5%).';
            }
        }
        if ($sizeStocks === null) {
            $postedStocks = is_array($_POST['variant_stock'] ?? null) ? $_POST['variant_stock'] : [];
            foreach (array_keys($sizePrices) as $sizeLabel) {
                $rawStock = trim((string) ($postedStocks[$sizeLabel] ?? ''));
                if ($rawStock !== '' && !preg_match('/^\d+$/', $rawStock)) {
                    $formErrors['variant_stock'][$sizeLabel] = $idMode ? 'Harus bilangan bulat >= 0.' : 'Must be a whole number >= 0.';
                }
            }
            $formErrors['stock'] = $idMode ? 'Stok varian tidak valid.' : 'Variant stock value is invalid.';
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', t('flash.product.invalid_stock'));
            header('Location: ' . $editRedirect);
            exit();
        }
        $stock = array_sum($sizeStocks);
        if ($stock < 1) {
            $formErrors['stock'] = $idMode
                ? 'Minimal 1 varian harus memiliki stok minimal 1 unit.'
                : 'At least 1 variant must have stock of at least 1 unit.';
        }

        if ($productId <= 0 || $name === '' || $categoryId <= 0 || $basePrice < 0 || $costPrice < 0) {
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', t('flash.product.invalid_update'));
            header('Location: ' . $editRedirect);
            exit();
        } elseif (!$marginsOk || isset($formErrors['price'])) {
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', t('flash.product.margin_invalid'));
            header('Location: ' . $editRedirect);
            exit();
        } elseif ($stock < 1) {
            $saveProductFormState($formKey, $_POST, $formErrors);
            set_flash('error', $formErrors['stock']);
            header('Location: ' . $editRedirect);
            exit();
        } else {
            $curStmt = mysqli_prepare($conn, 'SELECT image FROM products WHERE product_id = ?');
            mysqli_stmt_bind_param($curStmt, 'i', $productId);
            mysqli_stmt_execute($curStmt);
            $curRes = mysqli_stmt_get_result($curStmt);
            $curProd = $curRes ? mysqli_fetch_assoc($curRes) : null;
            mysqli_stmt_close($curStmt);

            if (!$curProd) {
                set_flash('error', t('flash.product.not_found'));
            } else {
                $upload = $handleImageUpload($_FILES['image'] ?? []);
                if (!$upload['ok']) {
                    $formErrors['image'] = (string) $upload['error'];
                    $saveProductFormState($formKey, $_POST, $formErrors);
                    set_flash('error', (string) $upload['error']);
                    header('Location: ' . $editRedirect);
                    exit();
                } else {
                    $existingImg = trim((string) ($curProd['image'] ?? ''));
                    $image = $upload['filename'] !== null ? (string) $upload['filename'] : ($existingImg !== '' ? $existingImg : 'placeholder-product.svg');
                    $stmt = mysqli_prepare(
                        $conn,
                        'UPDATE products
                         SET category_id = ?, product_name = ?, description = ?, price = ?, cost_price = ?, stock = ?, image = ?
                         WHERE product_id = ?'
                    );
                    mysqli_stmt_bind_param($stmt, 'issddisi', $categoryId, $name, $desc, $price, $costPrice, $stock, $image, $productId);
                    if (mysqli_stmt_execute($stmt)) {
                        $saveVariantsAndColors($conn, $productId, $sizePrices, $sizeStocks, $colors);
                        $removeImages = $_POST['remove_images'] ?? [];
                        if (is_array($removeImages)) {
                            $deleteGalleryImages($conn, $productId, $removeImages);
                        }
                        $galleryError = $saveGalleryUploads($conn, $productId, $_FILES['gallery_images'] ?? []);
                        $colorImgError = $saveInlineColorUploads($conn, $productId, $_FILES['inline_color_images'] ?? []);
                        if ($galleryError === null && $colorImgError !== null) {
                            $galleryError = $colorImgError;
                        }
                        $clearProductFormState($formKey);
                        $markProductFormSaved($formKey);
                        if ($galleryError !== null) {
                            set_flash('error', $galleryError);
                        } else {
                            set_flash('success', t('flash.product.updated', [':name' => $name]));
                        }
                    } else {
                        $saveProductFormState($formKey, $_POST, $formErrors);
                        set_flash('error', t('flash.product.failed_update'));
                        mysqli_stmt_close($stmt);
                        header('Location: ' . $editRedirect);
                        exit();
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
        header('Location: products.php');
        exit();
    }

    if ($action === 'delete_gallery_image') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        if ($productId <= 0 || $imageId <= 0) {
            set_flash('error', t('flash.product.invalid_id'));
            header('Location: products.php');
            exit();
        }

        $gStmt = mysqli_prepare($conn, 'SELECT image_name FROM product_images WHERE image_id = ? AND product_id = ?');
        mysqli_stmt_bind_param($gStmt, 'ii', $imageId, $productId);
        mysqli_stmt_execute($gStmt);
        $gRes = mysqli_stmt_get_result($gStmt);
        $gRow = $gRes ? mysqli_fetch_assoc($gRes) : null;
        mysqli_stmt_close($gStmt);

        if (!$gRow) {
            set_flash('error', t('flash.product.gallery_not_found'));
            header('Location: products.php?edit=' . $productId);
            exit();
        }

        $delStmt = mysqli_prepare($conn, 'DELETE FROM product_images WHERE image_id = ? AND product_id = ?');
        mysqli_stmt_bind_param($delStmt, 'ii', $imageId, $productId);
        mysqli_stmt_execute($delStmt);
        $deleted = mysqli_stmt_affected_rows($delStmt);
        mysqli_stmt_close($delStmt);

        if ($deleted > 0) {
            $imageName = basename((string) $gRow['image_name']);
            $inGallery = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM product_images WHERE image_name = ?');
            mysqli_stmt_bind_param($inGallery, 's', $imageName);
            mysqli_stmt_execute($inGallery);
            $inGalleryRes = mysqli_stmt_get_result($inGallery);
            $inGalleryRow = $inGalleryRes ? mysqli_fetch_assoc($inGalleryRes) : null;
            mysqli_stmt_close($inGallery);

            $inMain = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM products WHERE image = ?');
            mysqli_stmt_bind_param($inMain, 's', $imageName);
            mysqli_stmt_execute($inMain);
            $inMainRes = mysqli_stmt_get_result($inMain);
            $inMainRow = $inMainRes ? mysqli_fetch_assoc($inMainRes) : null;
            mysqli_stmt_close($inMain);

            $inColorImg = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM product_color_images WHERE image_name = ?');
            mysqli_stmt_bind_param($inColorImg, 's', $imageName);
            mysqli_stmt_execute($inColorImg);
            $inColorImgRes = mysqli_stmt_get_result($inColorImg);
            $inColorImgRow = $inColorImgRes ? mysqli_fetch_assoc($inColorImgRes) : null;
            mysqli_stmt_close($inColorImg);

            if ((int) ($inGalleryRow['cnt'] ?? 0) === 0 && (int) ($inMainRow['cnt'] ?? 0) === 0 && (int) ($inColorImgRow['cnt'] ?? 0) === 0) {
                $filePath = APP_ROOT . '/img/' . $imageName;
                if ($imageName !== '' && basename($imageName) === $imageName && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            set_flash('success', t('flash.product.gallery_deleted'));
        } else {
            set_flash('error', t('flash.product.gallery_delete_failed'));
        }
        header('Location: products.php?edit=' . $productId);
        exit();
    }

    if ($action === 'upload_color_images') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $colorName = trim((string) ($_POST['color_name'] ?? ''));
        if ($productId <= 0 || $colorName === '') {
            set_flash('error', t('flash.product.color_image_invalid'));
            header('Location: products.php' . ($productId > 0 ? '?edit=' . $productId : ''));
            exit();
        }
        $files = $normalizeUploads($_FILES['color_images'] ?? []);
        $maxStmt = mysqli_prepare($conn, 'SELECT COALESCE(MAX(sort_order), 0) AS max_sort FROM product_color_images WHERE product_id = ? AND color_name = ?');
        mysqli_stmt_bind_param($maxStmt, 'is', $productId, $colorName);
        mysqli_stmt_execute($maxStmt);
        $maxRes = mysqli_stmt_get_result($maxStmt);
        $maxRow = $maxRes ? mysqli_fetch_assoc($maxRes) : null;
        mysqli_stmt_close($maxStmt);
        $nextSort = (int) ($maxRow['max_sort'] ?? 0);

        $ins = mysqli_prepare($conn, 'INSERT INTO product_color_images (product_id, color_name, image_name, sort_order) VALUES (?, ?, ?, ?)');
        $added = 0;
        $uploadError = null;
        foreach ($files as $file) {
            if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $upload = $handleImageUpload($file);
            if (!$upload['ok']) {
                $uploadError = (string) $upload['error'];
                continue;
            }
            if ($upload['filename'] !== null) {
                $nextSort++;
                $imgName = (string) $upload['filename'];
                mysqli_stmt_bind_param($ins, 'issi', $productId, $colorName, $imgName, $nextSort);
                if (mysqli_stmt_execute($ins)) {
                    $added++;
                }
            }
        }
        mysqli_stmt_close($ins);

        if ($uploadError !== null) {
            set_flash('error', $uploadError);
        } elseif ($added > 0) {
            set_flash('success', t('flash.product.color_image_uploaded', [':count' => $added, ':color' => $colorName]));
        } else {
            set_flash('error', t('flash.product.color_image_invalid'));
        }
        header('Location: products.php?edit=' . $productId);
        exit();
    }

    if ($action === 'delete_color_image') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $colorImageId = (int) ($_POST['color_image_id'] ?? 0);
        if ($productId <= 0 || $colorImageId <= 0) {
            set_flash('error', t('flash.product.invalid_id'));
            header('Location: products.php');
            exit();
        }
        $gStmt = mysqli_prepare($conn, 'SELECT image_name FROM product_color_images WHERE color_image_id = ? AND product_id = ?');
        mysqli_stmt_bind_param($gStmt, 'ii', $colorImageId, $productId);
        mysqli_stmt_execute($gStmt);
        $gRes = mysqli_stmt_get_result($gStmt);
        $gRow = $gRes ? mysqli_fetch_assoc($gRes) : null;
        mysqli_stmt_close($gStmt);

        if (!$gRow) {
            set_flash('error', t('flash.product.gallery_not_found'));
            header('Location: products.php?edit=' . $productId);
            exit();
        }
        $delStmt = mysqli_prepare($conn, 'DELETE FROM product_color_images WHERE color_image_id = ? AND product_id = ?');
        mysqli_stmt_bind_param($delStmt, 'ii', $colorImageId, $productId);
        mysqli_stmt_execute($delStmt);
        $deleted = mysqli_stmt_affected_rows($delStmt);
        mysqli_stmt_close($delStmt);

        if ($deleted > 0) {
            $imageName = basename((string) $gRow['image_name']);
            $stillUsed = 0;
            foreach ([
                'SELECT COUNT(*) AS cnt FROM product_color_images WHERE image_name = ?',
                'SELECT COUNT(*) AS cnt FROM product_images WHERE image_name = ?',
                'SELECT COUNT(*) AS cnt FROM products WHERE image = ?',
            ] as $chkSql) {
                $cStmt = mysqli_prepare($conn, $chkSql);
                mysqli_stmt_bind_param($cStmt, 's', $imageName);
                mysqli_stmt_execute($cStmt);
                $cRes = mysqli_stmt_get_result($cStmt);
                $cRow = $cRes ? mysqli_fetch_assoc($cRes) : null;
                mysqli_stmt_close($cStmt);
                $stillUsed += (int) ($cRow['cnt'] ?? 0);
            }
            if ($stillUsed === 0) {
                $filePath = APP_ROOT . '/img/' . $imageName;
                if ($imageName !== '' && basename($imageName) === $imageName && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            set_flash('success', t('flash.product.color_image_deleted'));
        } else {
            set_flash('error', t('flash.product.gallery_delete_failed'));
        }
        header('Location: products.php?edit=' . $productId);
        exit();
    }

    if ($action === 'delete') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId <= 0) {
            set_flash('error', t('flash.product.invalid_id'));
        } else {
            $chk = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM order_items WHERE product_id = ?');
            mysqli_stmt_bind_param($chk, 'i', $productId);
            mysqli_stmt_execute($chk);
            $chkRes = mysqli_stmt_get_result($chk);
            $chkRow = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
            mysqli_stmt_close($chk);

            if ((int) ($chkRow['cnt'] ?? 0) > 0) {
                set_flash('error', t('flash.product.delete_has_orders'));
            } else {
                mysqli_begin_transaction($conn);
                try {
                    $cDel = mysqli_prepare($conn, 'DELETE FROM cart_items WHERE product_id = ?');
                    mysqli_stmt_bind_param($cDel, 'i', $productId);
                    mysqli_stmt_execute($cDel);
                    mysqli_stmt_close($cDel);

                    $vDel = mysqli_prepare($conn, 'DELETE FROM product_variants WHERE product_id = ?');
                    mysqli_stmt_bind_param($vDel, 'i', $productId);
                    mysqli_stmt_execute($vDel);
                    mysqli_stmt_close($vDel);

                    $colDel = mysqli_prepare($conn, 'DELETE FROM product_colors WHERE product_id = ?');
                    mysqli_stmt_bind_param($colDel, 'i', $productId);
                    mysqli_stmt_execute($colDel);
                    mysqli_stmt_close($colDel);

                    $imgDel = mysqli_prepare($conn, 'DELETE FROM product_images WHERE product_id = ?');
                    mysqli_stmt_bind_param($imgDel, 'i', $productId);
                    mysqli_stmt_execute($imgDel);
                    mysqli_stmt_close($imgDel);

                    $ciDel = mysqli_prepare($conn, 'DELETE FROM product_color_images WHERE product_id = ?');
                    mysqli_stmt_bind_param($ciDel, 'i', $productId);
                    mysqli_stmt_execute($ciDel);
                    mysqli_stmt_close($ciDel);

                    $wDel = mysqli_prepare($conn, 'DELETE FROM wishlists WHERE product_id = ?');
                    mysqli_stmt_bind_param($wDel, 'i', $productId);
                    mysqli_stmt_execute($wDel);
                    mysqli_stmt_close($wDel);

                    $promoDel = mysqli_prepare($conn, 'DELETE FROM promotions WHERE product_id = ?');
                    mysqli_stmt_bind_param($promoDel, 'i', $productId);
                    mysqli_stmt_execute($promoDel);
                    mysqli_stmt_close($promoDel);

                    $pDel = mysqli_prepare($conn, 'DELETE FROM products WHERE product_id = ?');
                    mysqli_stmt_bind_param($pDel, 'i', $productId);
                    mysqli_stmt_execute($pDel);
                    $affected = mysqli_stmt_affected_rows($pDel);
                    mysqli_stmt_close($pDel);

                    mysqli_commit($conn);
                    if ($affected > 0) {
                        set_flash('success', t('flash.product.deleted'));
                    } else {
                        set_flash('error', t('flash.product.not_found'));
                    }
                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    set_flash('error', t('flash.product.failed_delete'));
                }
            }
        }
        header('Location: products.php');
        exit();
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;

$categories = [];
$catRes = mysqli_query($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
while ($catRes && ($row = mysqli_fetch_assoc($catRes))) {
    $categories[] = $row;
}

$sql = 'SELECT p.*, c.category_name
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
$sql .= ' ORDER BY p.product_id DESC';

$products = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $products[] = $row;
}
mysqli_stmt_close($stmt);

$editingProduct = null;
$editingVariants = [];
$editingColors = '';
$editingColorList = [];
$editingGallery = [];
$editingColorImages = [];
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $eStmt = mysqli_prepare($conn, 'SELECT * FROM products WHERE product_id = ?');
    mysqli_stmt_bind_param($eStmt, 'i', $editId);
    mysqli_stmt_execute($eStmt);
    $eRes = mysqli_stmt_get_result($eStmt);
    if ($eRes) {
        $editingProduct = mysqli_fetch_assoc($eRes) ?: null;
    }
    mysqli_stmt_close($eStmt);
    if ($editingProduct) {
        $editingVariants = get_product_variants($conn, $editId);
        $editingColorList = get_product_colors($conn, $editId);
        $editingColors = implode(', ', $editingColorList);
        $ciRes = mysqli_query($conn, 'SELECT color_image_id, color_name, image_name, sort_order FROM product_color_images WHERE product_id = ' . (int) $editId . ' ORDER BY color_name ASC, sort_order ASC, color_image_id ASC');
        while ($ciRes && ($ciRow = mysqli_fetch_assoc($ciRes))) {
            $editingColorImages[] = $ciRow;
        }
        $gRes = mysqli_query($conn, 'SELECT image_id, image_name FROM product_images WHERE product_id = ' . (int) $editId . ' ORDER BY image_id ASC');
        while ($gRes && ($gRow = mysqli_fetch_assoc($gRes))) {
            $editingGallery[] = $gRow;
        }
    }
}

$formKey = $editingProduct ? 'edit:' . (int) $editingProduct['product_id'] : 'create';
$formOld = $_SESSION['admin_product_form_old'][$formKey] ?? null;
$formErrors = $_SESSION['admin_product_form_errors'][$formKey] ?? [];
$formJustSaved = !empty($_SESSION['admin_product_form_saved'][$formKey]);
unset(
    $_SESSION['admin_product_form_old'][$formKey],
    $_SESSION['admin_product_form_errors'][$formKey],
    $_SESSION['admin_product_form_saved'][$formKey]
);

return [
    'products' => $products,
    'categories' => $categories,
    'editing_product' => $editingProduct,
    'editing_variants' => $editingVariants,
    'editing_colors' => $editingColors,
    'editing_color_list' => $editingColorList,
    'editing_gallery' => $editingGallery,
    'editing_color_images' => $editingColorImages,
    'form_key' => $formKey,
    'form_old' => $formOld,
    'form_errors' => $formErrors,
    'form_just_saved' => $formJustSaved,
    'filters' => [
        'search' => $search,
        'category' => $categoryId,
    ],
    'flashes' => get_flashes(),
];
