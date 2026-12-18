<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inventory.php');
    exit();
}

verify_csrf_or_redirect('inventory.php');

$productId = (int) ($_POST['product_id'] ?? 0);
$rawStock = $_POST['stock'] ?? '';

if ($productId <= 0 || !is_numeric($rawStock) || (int) $rawStock < 0 || (string) (int) $rawStock !== trim((string) $rawStock)) {
    set_flash('error', t('flash.stock.invalid'));
    header('Location: inventory.php');
    exit();
}

$stock = (int) $rawStock;

$vStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM product_variants WHERE product_id = ?');
mysqli_stmt_bind_param($vStmt, 'i', $productId);
mysqli_stmt_execute($vStmt);
$vRes = mysqli_stmt_get_result($vStmt);
$vRow = $vRes ? mysqli_fetch_assoc($vRes) : null;
mysqli_stmt_close($vStmt);
if ((int) ($vRow['cnt'] ?? 0) > 0) {
    set_flash('error', t('flash.stock.variant_blocked'));
    header('Location: inventory.php');
    exit();
}

$stmt = mysqli_prepare($conn, 'UPDATE products SET stock = ? WHERE product_id = ?');
mysqli_stmt_bind_param($stmt, 'ii', $stock, $productId);
mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected >= 0) {
    set_flash('success', t('flash.stock.updated', [':stock' => $stock]));
} else {
    set_flash('error', t('flash.stock.failed'));
}

header('Location: inventory.php?updated=1');
exit();
