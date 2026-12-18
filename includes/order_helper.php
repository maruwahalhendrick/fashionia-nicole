<?php
declare(strict_types=1);

/**
 * Static shipping options. Cost is per order and never uses a third-party API.
 *
 * @return array<string, array{label_key: string, cost: float}>
 */
function shipping_options(): array
{
    return [
        'pickup' => ['label_key' => 'shipping.pickup', 'eta_key' => 'shipping.eta_pickup', 'courier' => 'Fashionia Store', 'cost' => 0.0],
        'sicepat_reg' => ['label_key' => 'shipping.sicepat_reg', 'eta_key' => 'shipping.eta_reg', 'courier' => 'SiCepat', 'cost' => 12000.0],
        'jne_reg' => ['label_key' => 'shipping.jne_reg', 'eta_key' => 'shipping.eta_reg', 'courier' => 'JNE', 'cost' => 15000.0],
        'jnt_reg' => ['label_key' => 'shipping.jnt_reg', 'eta_key' => 'shipping.eta_fast', 'courier' => 'J&T Express', 'cost' => 18000.0],
    ];
}

function get_shipping_option(string $code): ?array
{
    $options = shipping_options();
    return $options[$code] ?? null;
}

function shipping_method_label(string $code): string
{
    $option = get_shipping_option(trim($code));
    if ($option !== null) {
        return t($option['label_key']);
    }
    $legacy = trim($code);
    return $legacy !== '' ? $legacy : t('shipping.pickup');
}

function log_order_status($conn, int $orderId, string $status, string $note = ''): void
{
    $note = trim($note);
    if (function_exists('mb_substr')) {
        $note = mb_substr($note, 0, 255);
    } else {
        $note = substr($note, 0, 255);
    }
    $stmt = mysqli_prepare($conn, 'INSERT INTO order_status_logs (order_id, status, note) VALUES (?, ?, ?)');
    if (!$stmt) {
        return;
    }
    $noteParam = $note !== '' ? $note : null;
    mysqli_stmt_bind_param($stmt, 'iss', $orderId, $status, $noteParam);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * @return array<int, array<string, mixed>>
 */
function get_order_status_logs($conn, int $orderId): array
{
    $logs = [];
    $stmt = mysqli_prepare(
        $conn,
        'SELECT status, note, created_at FROM order_status_logs WHERE order_id = ? ORDER BY created_at ASC, log_id ASC'
    );
    if (!$stmt) {
        return $logs;
    }
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $logs[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $logs;
}

function normalize_phone_digits(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '62')) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

function whatsapp_number(): string
{
    $configured = trim((string) (getenv('FASHIONIA_WHATSAPP') ?: ''));
    return $configured !== '' ? $configured : '6281234567890';
}

function whatsapp_url(string $message): string
{
    return 'https://wa.me/' . preg_replace('/\D+/', '', whatsapp_number()) . '?text=' . rawurlencode($message);
}
