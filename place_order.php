<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login('login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit();
}

verify_csrf_or_redirect('checkout.php');

$userId = (int) $_SESSION['user_id'];
$recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$fullAddress = trim((string) ($_POST['full_address'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));
$paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
$voucherInput = trim((string) ($_POST['voucher_code'] ?? ''));

$allowedPaymentMethods = ['COD', 'Bank Transfer', 'E-Wallet'];
if (
    $recipientName === '' ||
    $phone === '' ||
    $fullAddress === '' ||
    $city === '' ||
    !in_array($paymentMethod, $allowedPaymentMethods, true)
) {
    set_flash('error', 'Mohon lengkapi seluruh informasi pengiriman dan metode pembayaran.');
    header('Location: checkout.php');
    exit();
}

$cStmt = mysqli_prepare($conn, 'SELECT cart_id FROM carts WHERE user_id = ?');
mysqli_stmt_bind_param($cStmt, 'i', $userId);
mysqli_stmt_execute($cStmt);
$cRes = mysqli_stmt_get_result($cStmt);
$cart = $cRes ? mysqli_fetch_assoc($cRes) : null;
mysqli_stmt_close($cStmt);

if (!$cart) {
    set_flash('error', 'Keranjang belanja Anda kosong.');
    header('Location: cart.php');
    exit();
}

$cartId = (int) $cart['cart_id'];

$iStmt = mysqli_prepare(
    $conn,
    'SELECT ci.product_id, ci.quantity, ci.selected_size, ci.selected_color,
            p.product_name, p.price, p.cost_price, p.stock
     FROM cart_items ci
     JOIN products p ON ci.product_id = p.product_id
     WHERE ci.cart_id = ?'
);
mysqli_stmt_bind_param($iStmt, 'i', $cartId);
mysqli_stmt_execute($iStmt);
$iRes = mysqli_stmt_get_result($iStmt);

$items = [];
$subtotal = 0.0;
while ($iRes && ($row = mysqli_fetch_assoc($iRes))) {
    if ((int) $row['quantity'] > (int) $row['stock']) {
        mysqli_stmt_close($iStmt);
        set_flash('error', 'Stok tidak mencukupi untuk produk ' . $row['product_name'] . '.');
        header('Location: cart.php');
        exit();
    }
    $items[] = $row;
    $subtotal += (float) $row['price'] * (int) $row['quantity'];
}
mysqli_stmt_close($iStmt);

if (empty($items)) {
    set_flash('error', 'Keranjang belanja Anda kosong.');
    header('Location: cart.php');
    exit();
}

// Validate optional voucher code before opening transaction
$voucherCheck = validate_voucher($conn, $voucherInput, $subtotal);
if (!$voucherCheck['valid']) {
    set_flash('error', (string) ($voucherCheck['error'] ?? 'Kode voucher tidak valid.'));
    header('Location: checkout.php');
    exit();
}

$appliedVoucherCode = $voucherCheck['voucher'] ? (string) $voucherCheck['voucher']['voucher_code'] : null;
$discountAmount = (float) $voucherCheck['discount'];
$totalAmount = max(0.0, round($subtotal - $discountAmount, 2));

mysqli_begin_transaction($conn);

try {
    // 1. Save delivery address
    $addrStmt = mysqli_prepare(
        $conn,
        'INSERT INTO addresses (user_id, recipient_name, phone, full_address, city) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($addrStmt, 'issss', $userId, $recipientName, $phone, $fullAddress, $city);
    if (!mysqli_stmt_execute($addrStmt)) {
        throw new RuntimeException('Gagal menyimpan alamat pengiriman.');
    }
    $addressId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($addrStmt);

    // 2. Generate collision-resistant order number
    $orderNumber = 'FASH' . date('YmdHis') . strtoupper(bin2hex(random_bytes(2)));

    // 3. Save order header
    $ordStmt = mysqli_prepare(
        $conn,
        "INSERT INTO orders (user_id, address_id, order_number, voucher_code, discount_amount, total_amount, order_status)
         VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
    );
    mysqli_stmt_bind_param($ordStmt, 'iissdd', $userId, $addressId, $orderNumber, $appliedVoucherCode, $discountAmount, $totalAmount);
    if (!mysqli_stmt_execute($ordStmt)) {
        throw new RuntimeException('Gagal membuat pesanan.');
    }
    $orderId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($ordStmt);

    // 4. Save each order item AND deduct stock atomically inside the loop
    $itemStmt = mysqli_prepare(
        $conn,
        'INSERT INTO order_items (order_id, product_id, product_name, quantity, price, cost_price, selected_size, selected_color)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stockStmt = mysqli_prepare(
        $conn,
        'UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?'
    );

    foreach ($items as $item) {
        $prodId = (int) $item['product_id'];
        $prodName = (string) $item['product_name'];
        $qty = (int) $item['quantity'];
        $price = (float) $item['price'];
        $costPrice = (float) ($item['cost_price'] ?? 0);
        $size = $item['selected_size'] ?? null;
        $color = $item['selected_color'] ?? null;

        mysqli_stmt_bind_param($itemStmt, 'iisiddss', $orderId, $prodId, $prodName, $qty, $price, $costPrice, $size, $color);
        if (!mysqli_stmt_execute($itemStmt)) {
            throw new RuntimeException('Gagal menyimpan item pesanan.');
        }

        mysqli_stmt_bind_param($stockStmt, 'iii', $qty, $prodId, $qty);
        if (!mysqli_stmt_execute($stockStmt) || mysqli_stmt_affected_rows($stockStmt) !== 1) {
            throw new RuntimeException('Stok tidak mencukupi untuk ' . $prodName . '.');
        }
    }

    mysqli_stmt_close($itemStmt);
    mysqli_stmt_close($stockStmt);

    // 5. Save simulated payment status
    $isPrepaid = in_array($paymentMethod, ['Bank Transfer', 'E-Wallet'], true);
    $paymentStatus = $isPrepaid ? 'Paid' : 'Pending';
    $paymentDate = $isPrepaid ? date('Y-m-d H:i:s') : null;

    $payStmt = mysqli_prepare(
        $conn,
        'INSERT INTO payments (order_id, payment_method, payment_status, payment_date) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($payStmt, 'isss', $orderId, $paymentMethod, $paymentStatus, $paymentDate);
    if (!mysqli_stmt_execute($payStmt)) {
        throw new RuntimeException('Gagal menyimpan data pembayaran.');
    }
    mysqli_stmt_close($payStmt);

    // 6. Clear cart after successful order
    $clrStmt = mysqli_prepare($conn, 'DELETE FROM cart_items WHERE cart_id = ?');
    mysqli_stmt_bind_param($clrStmt, 'i', $cartId);
    mysqli_stmt_execute($clrStmt);
    mysqli_stmt_close($clrStmt);

    mysqli_commit($conn);

    set_flash('success', 'Pesanan ' . $orderNumber . ' berhasil dibuat!');
    header('Location: order_success.php?order=' . urlencode($orderNumber));
    exit();
} catch (Throwable $e) {
    mysqli_rollback($conn);
    set_flash('error', 'Pesanan gagal diproses: ' . $e->getMessage());
    header('Location: checkout.php');
    exit();
}
