<?php
declare(strict_types=1);

/**
 * Validates a voucher code against the vouchers table and computes discount amount.
 *
 * @return array{valid:bool, voucher:?array, discount:float, error:?string}
 */
function validate_voucher($conn, string $rawCode, float $subtotal): array {
    $code = strtoupper(trim($rawCode));
    if ($code === '') {
        return ['valid' => true, 'voucher' => null, 'discount' => 0.0, 'error' => null];
    }

    $stmt = mysqli_prepare($conn, 'SELECT * FROM vouchers WHERE voucher_code = ?');
    mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $voucher = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$voucher) {
        return ['valid' => false, 'voucher' => null, 'discount' => 0.0, 'error' => 'Kode voucher tidak ditemukan.'];
    }

    if (($voucher['status'] ?? 'inactive') !== 'active') {
        return ['valid' => false, 'voucher' => null, 'discount' => 0.0, 'error' => 'Voucher sudah tidak aktif.'];
    }

    $today = date('Y-m-d');
    if (!empty($voucher['start_date']) && $today < $voucher['start_date']) {
        return ['valid' => false, 'voucher' => null, 'discount' => 0.0, 'error' => 'Voucher belum berlaku.'];
    }
    if (!empty($voucher['end_date']) && $today > $voucher['end_date']) {
        return ['valid' => false, 'voucher' => null, 'discount' => 0.0, 'error' => 'Voucher sudah kedaluwarsa.'];
    }

    $minPurchase = (float) ($voucher['minimum_purchase'] ?? 0);
    if ($subtotal < $minPurchase) {
        return [
            'valid' => false,
            'voucher' => null,
            'discount' => 0.0,
            'error' => 'Minimum belanja untuk voucher ini adalah ' . format_rupiah($minPurchase) . '.',
        ];
    }

    if ($voucher['usage_limit'] !== null && $voucher['usage_limit'] !== '') {
        $limit = (int) $voucher['usage_limit'];
        $uStmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS used_count FROM orders WHERE voucher_code = ? AND order_status != 'Cancelled'"
        );
        if ($uStmt) {
            mysqli_stmt_bind_param($uStmt, 's', $code);
            mysqli_stmt_execute($uStmt);
            $uRes = mysqli_stmt_get_result($uStmt);
            $uRow = $uRes ? mysqli_fetch_assoc($uRes) : null;
            mysqli_stmt_close($uStmt);
            if ((int) ($uRow['used_count'] ?? 0) >= $limit) {
                return ['valid' => false, 'voucher' => null, 'discount' => 0.0, 'error' => 'Kuota pemakaian voucher sudah habis.'];
            }
        }
    }

    $discountValue = (float) ($voucher['discount_value'] ?? 0);
    if (($voucher['discount_type'] ?? '') === 'percentage') {
        $discount = round($subtotal * ($discountValue / 100.0), 2);
    } else {
        $discount = $discountValue;
    }
    $discount = min($discount, $subtotal);

    return [
        'valid' => true,
        'voucher' => $voucher,
        'discount' => max(0.0, $discount),
        'error' => null,
    ];
}
