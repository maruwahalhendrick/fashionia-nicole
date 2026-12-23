<?php
declare(strict_types=1);

/**
 * Mock payment details and validity window helpers for local demo (no real gateway).
 * - E-Wallet / QRIS: valid for 15 minutes from order creation.
 * - Bank Transfer (VA): valid for 24 hours from order creation.
 */

function payment_validity_seconds(string $method): ?int
{
    if ($method === 'E-Wallet') {
        return 15 * 60; // 15 minutes for dynamic QRIS
    }
    if ($method === 'Bank Transfer') {
        return 24 * 60 * 60; // 24 hours for Virtual Account
    }
    return null;
}

function payment_expiry_timestamp(array $order): ?int
{
    $method = (string) ($order['payment_method'] ?? '');
    $validity = payment_validity_seconds($method);
    if ($validity === null) {
        return null;
    }
    $createdRaw = trim((string) ($order['created_at'] ?? ''));
    if ($createdRaw === '') {
        return null;
    }
    $createdTs = strtotime($createdRaw);
    if ($createdTs === false) {
        return null;
    }
    return $createdTs + $validity;
}

function is_payment_expired(array $order, ?int $now = null): bool
{
    $payStatus = (string) ($order['payment_status'] ?? 'Pending');
    $ordStatus = (string) ($order['order_status'] ?? 'Pending');
    if ($payStatus !== 'Pending' || $ordStatus === 'Cancelled') {
        return false;
    }
    $expiresTs = payment_expiry_timestamp($order);
    if ($expiresTs === null) {
        return false;
    }
    return ($now ?? time()) > $expiresTs;
}

function mock_va_number(string $orderNumber): string
{
    $digits = preg_replace('/\D+/', '', $orderNumber) ?? '';
    $tail = substr($digits, -10);
    return '8808' . str_pad($tail, 10, '0', STR_PAD_LEFT);
}

function mock_bank_account_number(): string
{
    return '1234567890';
}

function mock_qr_payload(array $order): string
{
    $number = (string) ($order['order_number'] ?? '');
    $total = (int) round((float) ($order['total_amount'] ?? 0));
    $expiresTs = payment_expiry_timestamp($order);
    $expPart = $expiresTs !== null ? '|EXPIRES=' . date('YmdHis', $expiresTs) : '';
    return 'FASHIONIA-QRIS|ORDER=' . $number . '|TOTAL=' . $total . '|TYPE=DYNAMIC' . $expPart;
}
