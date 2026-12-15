<?php
declare(strict_types=1);

require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_promotion'])) {
        $name = trim((string) ($_POST['promotion_name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['discount_type'] ?? '');
        $val = (float) ($_POST['discount_value'] ?? 0);
        $start = (string) ($_POST['start_date'] ?? '');
        $end = (string) ($_POST['end_date'] ?? '');

        if ($name === '' || !in_array($type, ['percentage', 'fixed'], true) || $val <= 0 || ($type === 'percentage' && $val > 100) || $start === '' || $end === '' || $end < $start) {
            set_flash('error', 'Data promosi tidak valid.');
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO promotions (promotion_name, description, discount_type, discount_value, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssdss', $name, $desc, $type, $val, $start, $end);
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Promosi berhasil dibuat.');
            } else {
                set_flash('error', 'Gagal membuat promosi.');
            }
            mysqli_stmt_close($stmt);
        }
        header('Location: marketing.php');
        exit();
    }

    if (isset($_POST['add_voucher'])) {
        $code = strtoupper(trim((string) ($_POST['voucher_code'] ?? '')));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['discount_type'] ?? '');
        $val = (float) ($_POST['discount_value'] ?? 0);
        $minPurchase = max(0, (float) ($_POST['minimum_purchase'] ?? 0));
        $start = (string) ($_POST['start_date'] ?? '');
        $end = (string) ($_POST['end_date'] ?? '');
        $limitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
        $limit = $limitRaw === '' ? null : max(1, (int) $limitRaw);

        if ($code === '' || !in_array($type, ['percentage', 'fixed'], true) || $val <= 0 || ($type === 'percentage' && $val > 100) || $start === '' || $end === '' || $end < $start) {
            set_flash('error', 'Data voucher tidak valid.');
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO vouchers (voucher_code, description, discount_type, discount_value, minimum_purchase, start_date, end_date, usage_limit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssddssi', $code, $desc, $type, $val, $minPurchase, $start, $end, $limit);
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Voucher berhasil dibuat.');
            } else {
                set_flash('error', 'Gagal membuat voucher (pastikan kode unik).');
            }
            mysqli_stmt_close($stmt);
        }
        header('Location: marketing.php#vouchers');
        exit();
    }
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
