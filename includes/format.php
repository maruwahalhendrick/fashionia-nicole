<?php
declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_rupiah(float|int|string|null $amount): string {
    return 'Rp ' . number_format((float) ($amount ?? 0), 0, ',', '.');
}

function asset_url(string $path, bool $fromAdmin = false): string {
    $prefix = $fromAdmin ? '../' : '';
    return $prefix . ltrim($path, '/');
}
