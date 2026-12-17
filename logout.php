<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$role = (string) ($_SESSION['role'] ?? '');

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'] ?? '/',
        $params['domain'] ?? '',
        (bool) ($params['secure'] ?? false),
        (bool) ($params['httponly'] ?? true)
    );
}
session_destroy();

header('Location: ' . ($role === 'admin' ? 'admin/login.php' : 'login.php'));
exit();
