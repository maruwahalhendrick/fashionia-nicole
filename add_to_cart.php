
<?php
session_start();
require_once "config/database.php";

// Make sure the customer is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Get product ID and quantity
$product_id = (int) $_POST["product_id"];
$quantity = (int) $_POST["quantity"];
$user_id = (int) $_SESSION["user_id"];

if ($product_id <= 0 || $quantity <= 0) {
    die("Invalid product or quantity.");
}

// Check product and available stock
$sql = "SELECT stock FROM products WHERE product_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    die("Product not found.");
}

if ($quantity > (int) $product["stock"]) {
    die("Sorry, not enough stock available.");
}

// Find the customer's cart
$sql = "SELECT cart_id FROM carts WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$cart = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Create a cart if one doesn't exist
if (!$cart) {
    $sql = "INSERT INTO carts (user_id) VALUES (?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $cart_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
} else {
    $cart_id = (int) $cart["cart_id"];
}

// Check whether the product is already in the cart
$sql = "SELECT cart_item_id, quantity FROM cart_items
        WHERE cart_id = ? AND product_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $cart_id, $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$item = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($item) {
    $new_quantity = (int) $item["quantity"] + $quantity;

    if ($new_quantity > (int) $product["stock"]) {
        die("The requested quantity exceeds available stock.");
    }

    $sql = "UPDATE cart_items SET quantity = ?
            WHERE cart_item_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt, "ii", $new_quantity, $item["cart_item_id"]
    );
} else {
    $sql = "INSERT INTO cart_items
            (cart_id, product_id, quantity)
            VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt, "iii", $cart_id, $product_id, $quantity
    );
}

mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: cart.php");
exit();
?>
