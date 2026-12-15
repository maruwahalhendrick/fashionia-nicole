
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$order_number = trim($_GET["order"] ?? "");

if ($order_number === "") {
    header("Location: index.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$sql = "SELECT order_number, total_amount, order_status, created_at
        FROM orders
        WHERE order_number = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "si", $order_number, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$order) {
    die("Order not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashionia - Order Successful</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            text-align: center;
            padding: 40px 15px;
        }

        .container {
            background: white;
            max-width: 600px;
            margin: 40px auto;
            padding: 40px;
            border-radius: 12px;
        }

        .success {
            color: #28a745;
            font-size: 60px;
        }

        h1 {
            color: #ee4d2d;
        }

        .order-number {
            font-weight: bold;
            color: #ee4d2d;
        }

        a {
            display: inline-block;
            background: #ee4d2d;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="success">✓</div>

    <h1>Order Placed Successfully!</h1>

    <p>Thank you for shopping with Fashionia.</p>

    <p>Your order number is:</p>

    <p class="order-number">
        <?php echo htmlspecialchars($order["order_number"]); ?>
    </p>

    <p>
        Total Amount:
        Rp <?php echo number_format($order["total_amount"], 0, ",", "."); ?>
    </p>

    <p>
        Order Status:
        <?php echo htmlspecialchars($order["order_status"]); ?>
    </p>

    <a href="index.php">Continue Shopping</a>

</div>

</body>
</html>
