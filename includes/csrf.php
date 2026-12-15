<?php
declare(strict_types=1);

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool {
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && $expected !== '' && hash_equals($expected, $submitted);
}

function verify_csrf_or_redirect(string $redirectTo): void {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        header('Location: ' . $redirectTo);
        exit();
    }
}
