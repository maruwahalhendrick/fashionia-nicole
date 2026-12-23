<?php
declare(strict_types=1);

require_login('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_orders.php');
    exit();
}

verify_csrf_or_redirect('my_orders.php');

$userId = (int) $_SESSION['user_id'];
$role = (string) ($_SESSION['role'] ?? 'customer');
$orderNumber = trim((string) ($_POST['order_number'] ?? ''));
$redirect = 'order_success.php?order=' . urlencode($orderNumber);

if ($orderNumber === '') {
    set_flash('error', t('flash.proof.not_owner'));
    header('Location: my_orders.php');
    exit();
}

if ($role === 'admin') {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT o.order_id, o.order_status, o.created_at, p.payment_method, p.payment_status, p.proof_image
         FROM orders o LEFT JOIN payments p ON o.order_id = p.order_id
         WHERE o.order_number = ?'
    );
    mysqli_stmt_bind_param($stmt, 's', $orderNumber);
} else {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT o.order_id, o.order_status, o.created_at, p.payment_method, p.payment_status, p.proof_image
         FROM orders o LEFT JOIN payments p ON o.order_id = p.order_id
         WHERE o.order_number = ? AND o.user_id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'si', $orderNumber, $userId);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$order = $res ? (mysqli_fetch_assoc($res) ?: null) : null;
mysqli_stmt_close($stmt);

if (!$order) {
    set_flash('error', t('flash.proof.not_owner'));
    header('Location: my_orders.php');
    exit();
}

if (!in_array((string) ($order['payment_method'] ?? ''), ['Bank Transfer', 'E-Wallet'], true)) {
    set_flash('error', t('flash.proof.cod_not_allowed'));
    header('Location: ' . $redirect);
    exit();
}

if ($role !== 'admin' && (($order['order_status'] ?? '') === 'Cancelled' || ($order['payment_status'] ?? 'Pending') === 'Failed' || is_payment_expired($order))) {
    set_flash('error', t('flash.proof.expired'));
    header('Location: ' . $redirect);
    exit();
}

$file = $_FILES['proof'] ?? null;
if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    set_flash('error', t('flash.proof.no_file'));
    header('Location: ' . $redirect);
    exit();
}
if ((int) ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
    set_flash('error', t('flash.proof.upload_failed'));
    header('Location: ' . $redirect);
    exit();
}
if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
    set_flash('error', t('flash.proof.too_big'));
    header('Location: ' . $redirect);
    exit();
}
$tmpName = (string) ($file['tmp_name'] ?? '');
if ($tmpName === '' || !is_file($tmpName)) {
    set_flash('error', t('flash.proof.upload_failed'));
    header('Location: ' . $redirect);
    exit();
}
$mime = '';
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string) finfo_file($finfo, $tmpName) : '';
    if ($finfo) {
        finfo_close($finfo);
    }
} elseif (function_exists('getimagesize')) {
    $imageInfo = @getimagesize($tmpName);
    $mime = is_array($imageInfo) ? (string) ($imageInfo['mime'] ?? '') : '';
}
if ($mime === '') {
    $head = (string) @file_get_contents($tmpName, false, null, 0, 12);
    if (str_starts_with($head, "\xFF\xD8\xFF")) {
        $mime = 'image/jpeg';
    } elseif (str_starts_with($head, "\x89PNG")) {
        $mime = 'image/png';
    } elseif (str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
        $mime = 'image/webp';
    }
}
$extMap = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extMap[$mime])) {
    set_flash('error', t('flash.proof.format'));
    header('Location: ' . $redirect);
    exit();
}

$dir = APP_ROOT . '/uploads/proofs';
if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
}
$filename = 'proof_' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
$dest = $dir . '/' . $filename;
$moved = is_uploaded_file($tmpName) ? move_uploaded_file($tmpName, $dest) : rename($tmpName, $dest);
if (!$moved) {
    set_flash('error', t('flash.proof.upload_failed'));
    header('Location: ' . $redirect);
    exit();
}

$orderId = (int) $order['order_id'];
$upd = mysqli_prepare($conn, 'UPDATE payments SET proof_image = ? WHERE order_id = ?');
mysqli_stmt_bind_param($upd, 'si', $filename, $orderId);
$ok = mysqli_stmt_execute($upd);
mysqli_stmt_close($upd);

if ($ok && !empty($order['proof_image'])) {
    $oldPath = $dir . '/' . basename((string) $order['proof_image']);
    if (is_file($oldPath) && $oldPath !== $dest) {
        @unlink($oldPath);
    }
}

set_flash($ok ? 'success' : 'error', $ok ? t('order_success.uploaded') : t('flash.proof.upload_failed'));
header('Location: ' . $redirect);
exit();
