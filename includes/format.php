<?php
declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_rupiah(float|int|string|null $amount): string {
    return 'Rp ' . number_format((float) ($amount ?? 0), 0, ',', '.');
}

function format_number_input(float|int|string|null $value): string {
    $raw = trim((string) ($value ?? ''));
    if ($raw === '') {
        return '';
    }
    if (preg_match('/^-?\d+$/', $raw)) {
        return number_format((int) $raw, 0, ',', '.');
    }
    if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $raw)) {
        return $raw;
    }
    if (is_numeric($raw)) {
        return number_format((float) $raw, 0, ',', '.');
    }
    $digits = preg_replace('/\D+/', '', $raw);
    return $digits === null || $digits === '' ? '' : number_format((int) $digits, 0, ',', '.');
}

function product_image_url(?string $image, bool $fromAdmin = false): string {
    $fallback = 'placeholder-product.svg';
    $clean = basename(trim((string) ($image ?? '')));
    if ($clean === '' || (defined('APP_ROOT') && !is_file(APP_ROOT . '/img/' . $clean))) {
        $clean = $fallback;
    }
    return asset_url('img/' . $clean, $fromAdmin);
}

function asset_url(string $path, bool $fromAdmin = false): string {
    $prefix = $fromAdmin ? '../' : '';
    return $prefix . ltrim($path, '/');
}

function color_swatch_hex(string $name): string {
    $key = strtolower(trim($name));
    $map = [
        'black' => '#1c1c1c', 'hitam' => '#1c1c1c',
        'white' => '#ffffff', 'putih' => '#ffffff',
        'cream' => '#f1e5d0', 'krem' => '#f1e5d0',
        'beige' => '#d8c3a5', 'khaki' => '#c3b091',
        'navy' => '#1f2a44', 'biru' => '#3b6ea5', 'blue' => '#3b6ea5', 'denim' => '#4e6f9e',
        'red' => '#b6363f', 'merah' => '#b6363f', 'maroon' => '#6e2233',
        'green' => '#3f7d5a', 'hijau' => '#3f7d5a', 'olive' => '#6b7a3a',
        'pink' => '#e8a3b4', 'rose' => '#d9899b',
        'brown' => '#7a4b2a', 'coklat' => '#7a4b2a', 'tan' => '#c29a6b',
        'grey' => '#8a8a8a', 'gray' => '#8a8a8a', 'abu' => '#8a8a8a', 'silver' => '#b9b9b9',
        'yellow' => '#e5c84b', 'kuning' => '#e5c84b', 'gold' => '#c9a24a',
        'purple' => '#7b5aa6', 'ungu' => '#7b5aa6', 'orange' => '#d9823b', 'oranye' => '#d9823b',
        'dusty pink' => '#d8a1ad', 'sage' => '#9caf88', 'charcoal' => '#3d4045',
        'mocha' => '#7a5c49', 'emerald' => '#1e6b52', 'champagne' => '#e8d6b9',
        'light blue' => '#9ec1e6', 'sand' => '#d6c5a9', 'taupe' => '#9c8c7c',
    ];
    if (isset($map[$key])) {
        return $map[$key];
    }
    return '#d9c7cf';
}
