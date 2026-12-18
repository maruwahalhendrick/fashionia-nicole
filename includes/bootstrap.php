<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once APP_ROOT . '/config/database.php';
require_once __DIR__ . '/format.php';
require_once __DIR__ . '/i18n.php';
set_lang_from_request();
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart_helper.php';
require_once __DIR__ . '/voucher.php';
require_once __DIR__ . '/pricing.php';
require_once __DIR__ . '/payment_helper.php';
require_once __DIR__ . '/order_helper.php';
