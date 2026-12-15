<?php
declare(strict_types=1);

require_admin('../login.php');

$handleImageUpload = static function (array $file): array {
    if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => null];
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal mengunggah gambar produk.'];
    }
    if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }
    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return ['ok' => false, 'filename' => null, 'error' => 'File upload tidak ditemukan.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string) finfo_file($finfo, $tmpName) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $extMap = [
        'image/jpeg' => 'jpeg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    $filename = 'prod_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
    $dest = APP_ROOT . '/img/' . $filename;
    $moved = is_uploaded_file($tmpName) ? move_uploaded_file($tmpName, $dest) : rename($tmpName, $dest);
    if (!$moved) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan file gambar ke server.'];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('products.php');

    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'create') {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['product_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['price'] ?? -1);
        $costPrice = (float) ($_POST['cost_price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? -1);

        if ($name === '' || $categoryId <= 0 || $price < 0 || $costPrice < 0 || $stock < 0) {
            set_flash('error', 'Pastikan nama produk, kategori, harga, modal, dan stok diisi dengan valid (>= 0).');
        } else {
            $upload = $handleImageUpload($_FILES['image'] ?? []);
            if (!$upload['ok']) {
                set_flash('error', (string) $upload['error']);
            } else {
                $image = (string) ($upload['filename'] ?? '');
                $stmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO products (category_id, product_name, description, price, cost_price, stock, image)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param($stmt, 'issddis', $categoryId, $name, $desc, $price, $costPrice, $stock, $image);
                if (mysqli_stmt_execute($stmt)) {
                    set_flash('success', 'Produk "' . $name . '" berhasil ditambahkan.');
                } else {
                    set_flash('error', 'Gagal menambahkan produk.');
                }
                mysqli_stmt_close($stmt);
            }
        }
        header('Location: products.php');
        exit();
    }

    if ($action === 'update') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['product_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['price'] ?? -1);
        $costPrice = (float) ($_POST['cost_price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? -1);

        if ($productId <= 0 || $name === '' || $categoryId <= 0 || $price < 0 || $costPrice < 0 || $stock < 0) {
            set_flash('error', 'Data perubahan produk tidak valid.');
        } else {
            $curStmt = mysqli_prepare($conn, 'SELECT image FROM products WHERE product_id = ?');
            mysqli_stmt_bind_param($curStmt, 'i', $productId);
            mysqli_stmt_execute($curStmt);
            $curRes = mysqli_stmt_get_result($curStmt);
            $curProd = $curRes ? mysqli_fetch_assoc($curRes) : null;
            mysqli_stmt_close($curStmt);

            if (!$curProd) {
                set_flash('error', 'Produk tidak ditemukan.');
            } else {
                $upload = $handleImageUpload($_FILES['image'] ?? []);
                if (!$upload['ok']) {
                    set_flash('error', (string) $upload['error']);
                } else {
                    $image = $upload['filename'] !== null ? (string) $upload['filename'] : (string) ($curProd['image'] ?? '');
                    $stmt = mysqli_prepare(
                        $conn,
                        'UPDATE products
                         SET category_id = ?, product_name = ?, description = ?, price = ?, cost_price = ?, stock = ?, image = ?
                         WHERE product_id = ?'
                    );
                    mysqli_stmt_bind_param($stmt, 'issddisi', $categoryId, $name, $desc, $price, $costPrice, $stock, $image, $productId);
                    if (mysqli_stmt_execute($stmt)) {
                        set_flash('success', 'Produk "' . $name . '" berhasil diperbarui.');
                    } else {
                        set_flash('error', 'Gagal memperbarui produk.');
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
        header('Location: products.php');
        exit();
    }

    if ($action === 'delete') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId <= 0) {
            set_flash('error', 'ID produk tidak valid.');
        } else {
            $chk = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM order_items WHERE product_id = ?');
            mysqli_stmt_bind_param($chk, 'i', $productId);
            mysqli_stmt_execute($chk);
            $chkRes = mysqli_stmt_get_result($chk);
            $chkRow = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
            mysqli_stmt_close($chk);

            if ((int) ($chkRow['cnt'] ?? 0) > 0) {
                set_flash('error', 'Produk tidak dapat dihapus karena sudah tercatat pada riwayat pesanan. Set stok ke 0 jika ingin menonaktifkan.');
            } else {
                mysqli_begin_transaction($conn);
                try {
                    $cDel = mysqli_prepare($conn, 'DELETE FROM cart_items WHERE product_id = ?');
                    mysqli_stmt_bind_param($cDel, 'i', $productId);
                    mysqli_stmt_execute($cDel);
                    mysqli_stmt_close($cDel);

                    $imgDel = mysqli_prepare($conn, 'DELETE FROM product_images WHERE product_id = ?');
                    mysqli_stmt_bind_param($imgDel, 'i', $productId);
                    mysqli_stmt_execute($imgDel);
                    mysqli_stmt_close($imgDel);

                    $pDel = mysqli_prepare($conn, 'DELETE FROM products WHERE product_id = ?');
                    mysqli_stmt_bind_param($pDel, 'i', $productId);
                    mysqli_stmt_execute($pDel);
                    $affected = mysqli_stmt_affected_rows($pDel);
                    mysqli_stmt_close($pDel);

                    mysqli_commit($conn);
                    if ($affected > 0) {
                        set_flash('success', 'Produk berhasil dihapus.');
                    } else {
                        set_flash('error', 'Produk tidak ditemukan.');
                    }
                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    set_flash('error', 'Gagal menghapus produk.');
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
}

return [
    'products' => $products,
    'categories' => $categories,
    'editing_product' => $editingProduct,
    'filters' => [
        'search' => $search,
        'category' => $categoryId,
    ],
    'flashes' => get_flashes(),
];
