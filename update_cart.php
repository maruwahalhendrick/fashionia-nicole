
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cart.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$cart_item_id = (int) ($_POST["cart_item_id"] ?? 0);
$quantity = (int) ($_POST["quantity"] ?? 0);

if ($cart_item_id <= 0 || $quantity <= 0) {
    header("Location: cart.php");
    exit();
}

// Verify that this cart item belongs to the logged-in customer
$sql = "SELECT ci.product_id, p.stock
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE ci.cart_item_id = ? AND c.user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $cart_item_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$item = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$item) {
    header("Location: cart.php");
    exit();
}

if ($quantity > (int) $item["stock"]) {
    header("Location: cart.php?error=stock");
    exit();
}

// Update the selected cart item
$sql = "UPDATE cart_items
        SET quantity = ?
        WHERE cart_item_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $quantity, $cart_item_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: cart.php?updated=1");
exit();
?>
