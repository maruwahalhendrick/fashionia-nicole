<?php
declare(strict_types=1);

require_admin('login.php');

$isIdLang = static fn (): bool => function_exists('current_lang') && current_lang() === 'id';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('marketing.php');

    $action = (string) ($_POST['action'] ?? '');
    $idMode = $isIdLang();

    // --- PROMOTIONS ---
    if (isset($_POST['add_promotion']) || $action === 'create_promotion') {
        $name = trim((string) ($_POST['promotion_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['discount_type'] ?? '');
        $valParsed = $parseMoneyInput($_POST['discount_value'] ?? null);
        $val = $valParsed ?? 0.0;
        $start = trim((string) ($_POST['start_date'] ?? ''));
        $end = trim((string) ($_POST['end_date'] ?? ''));
        $productIdRaw = trim((string) ($_POST['product_id'] ?? ''));
        $productId = $productIdRaw === '' ? null : (int) $productIdRaw;

        $errors = [];
        if ($name === '') {
            $errors['promotion_name'] = $idMode ? 'Nama promosi wajib diisi.' : 'Promotion name is required.';
        }
        if (!in_array($type, ['percentage', 'fixed'], true)) {
            $errors['discount_type'] = $idMode ? 'Pilih jenis diskon yang valid.' : 'Select a valid discount type.';
        }
        if ($val <= 0) {
            $errors['discount_value'] = $idMode ? 'Nilai diskon harus lebih dari 0.' : 'Discount value must be greater than 0.';
        } elseif ($type === 'percentage' && $val > 100) {
            $errors['discount_value'] = $idMode ? 'Diskon persentase maksimal 100%.' : 'Percentage discount cannot exceed 100%.';
        }
        if ($start === '') {
            $errors['start_date'] = $idMode ? 'Tanggal mulai wajib diisi.' : 'Start date is required.';
        }
        if ($end === '') {
            $errors['end_date'] = $idMode ? 'Tanggal selesai wajib diisi.' : 'End date is required.';
        } elseif ($start !== '' && $end < $start) {
            $errors['end_date'] = $idMode ? 'Tanggal selesai tidak boleh sebelum tanggal mulai.' : 'End date cannot be earlier than start date.';
        }
        if ($productId !== null && $productId <= 0) {
            $errors['product_id'] = $idMode ? 'Cakupan produk tidak valid.' : 'Invalid product scope.';
        }

        if ($errors !== []) {
            $_SESSION['admin_marketing_old']['promotion'] = $_POST;
            $_SESSION['admin_marketing_errors']['promotion'] = $errors;
            set_flash('error', t('flash.promo.invalid'));
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO promotions (product_id, promotion_name, description, discount_type, discount_value, start_date, end_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
            );
            mysqli_stmt_bind_param($stmt, 'isssdss', $productId, $name, $desc, $type, $val, $start, $end);
            if (mysqli_stmt_execute($stmt)) {
                unset($_SESSION['admin_marketing_old']['promotion'], $_SESSION['admin_marketing_errors']['promotion']);
                set_flash('success', t('flash.promo.created', [':name' => $name]));
            } else {
                $_SESSION['admin_marketing_old']['promotion'] = $_POST;
                set_flash('error', t('flash.promo.failed'));
            }
            mysqli_stmt_close($stmt);
        }
        header('Location: marketing.php#promosi');
        exit();
    }

    if ($action === 'toggle_promotion') {
        $promoId = (int) ($_POST['promotion_id'] ?? 0);
        if ($promoId > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE promotions
                 SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END
                 WHERE promotion_id = ?"
            );
            mysqli_stmt_bind_param($stmt, 'i', $promoId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', t('flash.promo.toggled'));
        }
        header('Location: marketing.php#promosi');
        exit();
    }

    if ($action === 'delete_promotion') {
        $promoId = (int) ($_POST['promotion_id'] ?? 0);
        if ($promoId > 0) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM promotions WHERE promotion_id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $promoId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', t('flash.promo.deleted'));
        }
        header('Location: marketing.php#promosi');
        exit();
    }

    // --- VOUCHERS ---
    if (isset($_POST['add_voucher']) || $action === 'create_voucher') {
        $code = strtoupper(preg_replace('/\s+/', '', trim((string) ($_POST['voucher_code'] ?? ''))) ?? '');
        $desc = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['discount_type'] ?? '');
        $valParsed = $parseMoneyInput($_POST['discount_value'] ?? null);
        $val = $valParsed ?? 0.0;
        $minRaw = trim((string) ($_POST['minimum_purchase'] ?? ''));
        $minPurchase = $minRaw === '' ? 0.0 : max(0.0, (float) ($parseMoneyInput($minRaw) ?? 0.0));
        $start = trim((string) ($_POST['start_date'] ?? ''));
        $end = trim((string) ($_POST['end_date'] ?? ''));
        $limitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
        $limit = $limitRaw === '' ? null : max(1, (int) $limitRaw);

        $errors = [];
        if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
            $errors['voucher_code'] = $idMode ? 'Kode 3–50 karakter (huruf kapital, angka, _ atau -).' : 'Code must be 3–50 characters (A-Z, 0-9, _, -).';
        }
        if (!in_array($type, ['percentage', 'fixed'], true)) {
            $errors['discount_type'] = $idMode ? 'Pilih jenis diskon yang valid.' : 'Select a valid discount type.';
        }
        if ($val <= 0) {
            $errors['discount_value'] = $idMode ? 'Nilai diskon harus lebih dari 0.' : 'Discount value must be greater than 0.';
        } elseif ($type === 'percentage' && $val > 100) {
            $errors['discount_value'] = $idMode ? 'Diskon persentase maksimal 100%.' : 'Percentage discount cannot exceed 100%.';
        }
        if ($start === '') {
            $errors['start_date'] = $idMode ? 'Tanggal mulai wajib diisi.' : 'Start date is required.';
        }
        if ($end === '') {
            $errors['end_date'] = $idMode ? 'Tanggal selesai wajib diisi.' : 'End date is required.';
        } elseif ($start !== '' && $end < $start) {
            $errors['end_date'] = $idMode ? 'Tanggal selesai tidak boleh sebelum tanggal mulai.' : 'End date cannot be earlier than start date.';
        }

        if ($errors !== []) {
            $_SESSION['admin_marketing_old']['voucher'] = array_merge($_POST, ['voucher_code' => $code]);
            $_SESSION['admin_marketing_errors']['voucher'] = $errors;
            set_flash('error', t('flash.voucher.invalid'));
        } else {
            $chk = mysqli_prepare($conn, 'SELECT voucher_id FROM vouchers WHERE voucher_code = ?');
            mysqli_stmt_bind_param($chk, 's', $code);
            mysqli_stmt_execute($chk);
            $chkRes = mysqli_stmt_get_result($chk);
            $exists = $chkRes && mysqli_num_rows($chkRes) > 0;
            mysqli_stmt_close($chk);

            if ($exists) {
                $_SESSION['admin_marketing_old']['voucher'] = array_merge($_POST, ['voucher_code' => $code]);
                $_SESSION['admin_marketing_errors']['voucher'] = [
                    'voucher_code' => $idMode ? 'Kode voucher ini sudah digunakan.' : 'This voucher code already exists.',
                ];
                set_flash('error', t('flash.voucher.exists', [':code' => $code]));
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO vouchers (voucher_code, description, discount_type, discount_value, minimum_purchase, start_date, end_date, usage_limit, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
                );
                mysqli_stmt_bind_param($stmt, 'sssddssi', $code, $desc, $type, $val, $minPurchase, $start, $end, $limit);
                if (mysqli_stmt_execute($stmt)) {
                    unset($_SESSION['admin_marketing_old']['voucher'], $_SESSION['admin_marketing_errors']['voucher']);
                    set_flash('success', t('flash.voucher.created', [':code' => $code]));
                } else {
                    $_SESSION['admin_marketing_old']['voucher'] = array_merge($_POST, ['voucher_code' => $code]);
                    set_flash('error', t('flash.voucher.failed'));
                }
                mysqli_stmt_close($stmt);
            }
        }
        header('Location: marketing.php#voucher');
        exit();
    }

    if ($action === 'toggle_voucher') {
        $voucherId = (int) ($_POST['voucher_id'] ?? 0);
        if ($voucherId > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE vouchers
                 SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END
                 WHERE voucher_id = ?"
            );
            mysqli_stmt_bind_param($stmt, 'i', $voucherId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', t('flash.voucher.toggled'));
        }
        header('Location: marketing.php#voucher');
        exit();
    }

    if ($action === 'delete_voucher') {
        $voucherId = (int) ($_POST['voucher_id'] ?? 0);
        if ($voucherId > 0) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM vouchers WHERE voucher_id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $voucherId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', t('flash.voucher.deleted'));
        }
        header('Location: marketing.php#voucher');
        exit();
    }

    header('Location: marketing.php');
    exit();
}

$products = [];
$prodRes = mysqli_query($conn, 'SELECT product_id, product_name FROM products ORDER BY product_name ASC');
while ($prodRes && ($row = mysqli_fetch_assoc($prodRes))) {
    $products[] = $row;
}

$promotions = [];
$pRes = mysqli_query(
    $conn,
    'SELECT pr.*, p.product_name FROM promotions pr LEFT JOIN products p ON pr.product_id = p.product_id ORDER BY pr.promotion_id DESC'
);
while ($pRes && ($row = mysqli_fetch_assoc($pRes))) {
    $promotions[] = $row;
}

$vouchers = [];
$vRes = mysqli_query($conn, 'SELECT * FROM vouchers ORDER BY voucher_id DESC');
while ($vRes && ($row = mysqli_fetch_assoc($vRes))) {
    $vouchers[] = $row;
}

$oldMarketing = $_SESSION['admin_marketing_old'] ?? [];
$errMarketing = $_SESSION['admin_marketing_errors'] ?? [];
unset($_SESSION['admin_marketing_old'], $_SESSION['admin_marketing_errors']);

return [
    'products' => $products,
    'promotions' => $promotions,
    'vouchers' => $vouchers,
    'form_old' => $oldMarketing,
    'form_errors' => $errMarketing,
    'flashes' => get_flashes(),
];
