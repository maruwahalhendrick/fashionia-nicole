<?php
declare(strict_types=1);

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'user_id' => (int) $_SESSION['user_id'],
        'full_name' => (string) ($_SESSION['full_name'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? 'customer'),
    ];
}

function require_login(string $redirectTo = 'login.php'): void {
    if (empty($_SESSION['user_id'])) {
        set_flash('error', t('auth.login_required'));
        header('Location: ' . $redirectTo);
        exit();
    }
}

function require_admin(string $redirectTo = 'login.php'): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ' . $redirectTo);
        exit();
    }
}
