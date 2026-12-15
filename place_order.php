
<?php
session_start();
require_once "config/database.php";

// Make sure the customer is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Accept checkout form submission only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$recipient_name = trim($_POST["recipient_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$full_address = trim($_POST["full_address"] ?? "");
$city = trim($_POST["city"] ?? "");
$payment_method = trim($_POST["payment_method"] ?? "");

if (
    $recipient_name === "" ||
    $phone === "" ||
    $full_address === "" ||
    $city === "" ||
    !in_array($payment_method, ["COD", "Bank Transfer", "E-Wallet"], true)
) {
    die("Please complete all checkout information.");
}

// Get the customer's cart
$sql = "SELECT c.cart_id
        FROM carts c
        WHERE c.user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$cart = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$cart) {
    die("Your shopping cart is empty.");
}

$cart_id = (int) $cart["cart_id"];

// Get cart products
$sql = "SELECT ci.product_id, ci.quantity,
               p.product_name, p.price, p.stock
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $cart_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;

while ($item = mysqli_fetch_assoc($result)) {
    if ($item["quantity"] > $item["stock"]) {
        die("Insufficient stock for " . htmlspecialchars($item["product_name"]));
    }

    $items[] = $item;
    $total += $item["price"] * $item["quantity"];
}

mysqli_stmt_close($stmt);

if (empty($items)) {
    die("Your shopping cart is empty.");
}

// Start saving the order
mysqli_begin_transaction($conn);

try {
    // Save delivery address
    $sql = "INSERT INTO addresses
            (user_id, recipient_name, phone, full_address, city)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt, "issss",
        $user_id, $recipient_name, $phone, $full_address, $city
    );
    mysqli_stmt_execute($stmt);
    $address_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    // Create order number
    $order_number = "FASH" . date("YmdHis") . rand(100, 999);

    // Save order
    $sql = "INSERT INTO orders
            (user_id, address_id, order_number, total_amount, order_status)
            VALUES (?, ?, ?, ?, 'Pending')";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt, "iisd",
        $user_id, $address_id, $order_number, $total
    );
    mysqli_stmt_execute($stmt);
    $order_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    // Save each product in the order
    $sql = "INSERT INTO order_items
            (order_id, product_id, product_name, quantity, price)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    foreach ($items as $item) {
        mysqli_stmt_bind_param(
            $stmt, "iisid",
            $order_id,
            $item["product_id"],
            $item["product_name"],
            $item["quantity"],
            $item["price"]
        );
        mysqli_stmt_execute($stmt);
    }// Deduct purchased quantity from product stock
$stock_sql = "UPDATE products SET stock = stock - ?
              WHERE product_id = ? AND stock >= ?";

$stock_stmt = mysqli_prepare($conn, $stock_sql);

mysqli_stmt_bind_param(
    $stock_stmt,
    "iii",
    $item["quantity"],
    $item["product_id"],
    $item["quantity"]
);

mysqli_stmt_execute($stock_stmt);

if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {
    throw new Exception("Insufficient stock for " . $item["product_name"]);
}

mysqli_stmt_close($stock_stmt);

    mysqli_stmt_close($stmt);

    // Save payment method
    $sql = "INSERT INTO payments
            (order_id, payment_method, payment_status)
            VALUES (?, ?, 'Pending')";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "is", $order_id, $payment_method);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Empty the cart after successful order
    $sql = "DELETE FROM cart_items WHERE cart_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $cart_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: order_success.php?order=" . urlencode($order_number));
    exit();

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Unable to place your order. Please try again.");
}
?>
