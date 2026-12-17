<?php
declare(strict_types=1);

/**
 * Mock payment details for the local demo (no real gateway).
 */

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
    return 'FASHIONIA-QRIS|ORDER=' . $number . '|TOTAL=' . $total . '|TYPE=DYNAMIC';
}
