<?php
declare(strict_types=1);

require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('marketing.php');

    $action = (string) ($_POST['action'] ?? '');

    // --- PROMOTIONS ---
    if (isset($_POST['add_promotion']) || $action === 'create_promotion') {
        $name = trim((string) ($_POST['promotion_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['discount_type'] ?? '');
        $val = (float) ($_POST['discount_value'] ?? 0);
        $start = (string) ($_POST['start_date'] ?? '');
        $end = (string) ($_POST['end_date'] ?? '');

        if (
            $name === '' ||
            !in_array($type, ['percentage', 'fixed'], true) ||
            $val <= 0 ||
            ($type === 'percentage' && $val > 100) ||
            $start === '' ||
            $end === '' ||
            $end < $start
        ) {
            set_flash('error', 'Data promosi tidak valid. Pastikan nilai diskon dan rentang tanggal benar.');
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO promotions (promotion_name, description, discount_type, discount_value, start_date, end_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'active')"
            );
            mysqli_stmt_bind_param($stmt, 'sssdss', $name, $desc, $type, $val, $start, $end);
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Promosi "' . $name . '" berhasil dibuat.');
            } else {
                set_flash('error', 'Gagal membuat promosi.');
            }
            mysqli_stmt_close($stmt);
        }
        header('Location: marketing.php');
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
            set_flash('success', 'Status promosi diperbarui.');
        }
        header('Location: marketing.php');
        exit();
    }

    if ($action === 'delete_promotion') {
        $promoId = (int) ($_POST['promotion_id'] ?? 0);
        if ($promoId > 0) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM promotions WHERE promotion_id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $promoId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', 'Promosi berhasil dihapus.');
        }
        header('Location: marketing.php');
        exit();
    }

    // --- VOUCHERS ---
    if (isset($_POST['add_voucher']) || $action === 'create_voucher') {
        $code = strtoupper(trim((string) ($_POST['voucher_code'] ?? '')));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['discount_type'] ?? '');
        $val = (float) ($_POST['discount_value'] ?? 0);
        $minPurchase = max(0.0, (float) ($_POST['minimum_purchase'] ?? 0));
        $start = (string) ($_POST['start_date'] ?? '');
        $end = (string) ($_POST['end_date'] ?? '');
        $limitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
        $limit = $limitRaw === '' ? null : max(1, (int) $limitRaw);

        if (
            $code === '' ||
            !preg_match('/^[A-Z0-9_-]{3,50}$/', $code) ||
            !in_array($type, ['percentage', 'fixed'], true) ||
            $val <= 0 ||
            ($type === 'percentage' && $val > 100) ||
            $start === '' ||
            $end === '' ||
            $end < $start
        ) {
            set_flash('error', 'Data voucher tidak valid. Gunakan kode 3–50 huruf/angka tanpa spasi dan rentang tanggal valid.');
        } else {
            $chk = mysqli_prepare($conn, 'SELECT voucher_id FROM vouchers WHERE voucher_code = ?');
            mysqli_stmt_bind_param($chk, 's', $code);
            mysqli_stmt_execute($chk);
            $chkRes = mysqli_stmt_get_result($chk);
            $exists = $chkRes && mysqli_num_rows($chkRes) > 0;
            mysqli_stmt_close($chk);

            if ($exists) {
                set_flash('error', 'Kode voucher "' . $code . '" sudah digunakan.');
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO vouchers (voucher_code, description, discount_type, discount_value, minimum_purchase, start_date, end_date, usage_limit, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
                );
                mysqli_stmt_bind_param($stmt, 'sssddssi', $code, $desc, $type, $val, $minPurchase, $start, $end, $limit);
                if (mysqli_stmt_execute($stmt)) {
                    set_flash('success', 'Voucher "' . $code . '" berhasil dibuat.');
                } else {
                    set_flash('error', 'Gagal membuat voucher.');
                }
                mysqli_stmt_close($stmt);
            }
        }
        header('Location: marketing.php#vouchers');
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
            set_flash('success', 'Status voucher diperbarui.');
        }
        header('Location: marketing.php#vouchers');
        exit();
    }

    if ($action === 'delete_voucher') {
        $voucherId = (int) ($_POST['voucher_id'] ?? 0);
        if ($voucherId > 0) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM vouchers WHERE voucher_id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $voucherId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', 'Voucher berhasil dihapus.');
        }
        header('Location: marketing.php#vouchers');
        exit();
    }

    header('Location: marketing.php');
    exit();
}

$promotions = [];
$pRes = mysqli_query($conn, 'SELECT * FROM promotions ORDER BY promotion_id DESC');
while ($pRes && ($row = mysqli_fetch_assoc($pRes))) {
    $promotions[] = $row;
}

$vouchers = [];
$vRes = mysqli_query($conn, 'SELECT * FROM vouchers ORDER BY voucher_id DESC');
while ($vRes && ($row = mysqli_fetch_assoc($vRes))) {
    $vouchers[] = $row;
}

return [
    'promotions' => $promotions,
    'vouchers' => $vouchers,
    'flashes' => get_flashes(),
];
