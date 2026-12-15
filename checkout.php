
<?php
session_start();
require_once "config/database.php";

// Make sure customer is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

// Get customer's cart
$sql = "SELECT ci.quantity, p.product_name, p.price, p.image
        FROM carts c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE c.user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;

while ($item = mysqli_fetch_assoc($result)) {
    $items[] = $item;
    $total += $item["price"] * $item["quantity"];
}

mysqli_stmt_close($stmt);

if (empty($items)) {
    die("Your shopping cart is empty. <a href='index.php'>Continue Shopping</a>");
}

$error = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $recipient = trim($_POST["recipient_name"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["full_address"]);
    $city = trim($_POST["city"]);
    $payment = $_POST["payment_method"];

    if ($recipient === "" || $phone === "" || $address === "" || $city === "") {
        $error = "Please complete all delivery details.";
    } elseif (!in_array($payment, ["COD", "Bank Transfer", "E-Wallet"], true)) {
        $error = "Please select a valid payment method.";
    } else {
        $sql = "INSERT INTO addresses
                (user_id, recipient_name, phone, full_address, city)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $stmt, "issss",
            $user_id, $recipient, $phone, $address, $city
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = true;
        } else {
            $error = "Could not save your delivery address.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fashionia - Checkout</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #222;
}
header {
    background: #ee4d2d;
    color: white;
    padding: 22px 7%;
}
header h1 { margin: 0; }
.container {
    max-width: 950px;
    margin: 35px auto;
    padding: 30px;
    background: white;
    border-radius: 10px;
}
h2 { margin-top: 0; }
input, textarea, select {
    width: 100%;
    padding: 12px;
    margin: 8px 0 18px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}
textarea { min-height: 90px; }
button {
    background: #ee4d2d;
    color: white;
    border: none;
    padding: 14px 25px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
}
.error { color: red; }
.success { color: green; }
.product {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px solid #eee;
}
.total {
    text-align: right;
    font-size: 22px;
    font-weight: bold;
    margin: 20px 0;
}
</style>
</head>
<body>

<header>
    <h1>Fashionia - Checkout</h1>
</header>

<div class="container">

<?php if ($success) { ?>

    <h2 class="success">Delivery address saved!</h2>
    <p>Your checkout details have been saved.</p>
    <p>Payment method: <?php echo htmlspecialchars($payment); ?></p>
    <a href="cart.php">Return to Shopping Cart</a>

<?php } else { ?>

    <h2>Delivery Information</h2>

    <?php if ($error !== "") { ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php } ?>

    <form action="place_order.php" method="POST">

        <label>Recipient Name</label>
        <input type="text" name="recipient_name" required>

        <label>Phone Number</label>
        <input type="tel" name="phone" required>

        <label>Full Delivery Address</label>
        <textarea name="full_address" required></textarea>

        <label>City</label>
        <input type="text" name="city" required>

        <h2>Order Summary</h2>

        <?php foreach ($items as $item) { ?>
            <div class="product">
                <span>
                    <?php echo htmlspecialchars($item["product_name"]); ?>
                    × <?php echo (int) $item["quantity"]; ?>
                </span>
                <span>
                    Rp <?php echo number_format($item["price"] * $item["quantity"], 0, ",", "."); ?>
                </span>
            </div>
        <?php } ?>

        <div class="total">
            Total: Rp <?php echo number_format($total, 0, ",", "."); ?>
        </div>

        <label>Payment Method</label>
        <select name="payment_method" required>
            <option value="">Choose payment method</option>
            <option value="COD">Cash on Delivery (COD)</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="E-Wallet">E-Wallet</option>
        </select>

        <button type="submit">Continue</button>

    </form>

<?php } ?>

</div>
</body>
</html>
