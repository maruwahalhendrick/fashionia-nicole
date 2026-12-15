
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

if ($cart_item_id <= 0) {
    header("Location: cart.php");
    exit();
}

// Remove only an item belonging to the logged-in customer
$sql = "DELETE ci FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        WHERE ci.cart_item_id = ? AND c.user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $cart_item_id, $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: cart.php?removed=1");
exit();
?>
