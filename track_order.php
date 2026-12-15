
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$order_number = trim($_GET["order"] ?? "");

if ($order_number === "") {
    die("Order number not found.");
}

$sql = "SELECT order_number, order_status, created_at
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

$status = strtolower($order["order_status"]);

$steps = ["Pending", "Processing", "Shipped", "Delivered"];

$status_index = array_search(
    ucfirst($status),
    $steps
);

if ($status_index === false) {
    $status_index = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fashionia - Track Order</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    margin: 0;
}

header {
    background: #ee4d2d;
    color: white;
    padding: 20px 7%;
    font-size: 25px;
    font-weight: bold;
}

.container {
    max-width: 750px;
    margin: 50px auto;
    background: white;
    padding: 35px;
    border-radius: 10px;
}

h2 {
    color: #333;
}

.order-number {
    color: #ee4d2d;
    font-weight: bold;
}

.tracking {
    display: flex;
    justify-content: space-between;
    margin: 45px 0;
    gap: 8px;
}

.step {
    flex: 1;
    text-align: center;
    color: #999;
}

.circle {
    width: 35px;
    height: 35px;
    line-height: 35px;
    border-radius: 50%;
    background: #ddd;
    color: white;
    margin: 0 auto 10px;
    font-weight: bold;
}

.step.active {
    color: #ee4d2d;
    font-weight: bold;
}

.step.active .circle {
    background: #ee4d2d;
}

.button {
    display: inline-block;
    background: #ee4d2d;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 5px;
}
</style>
</head>

<body>

<header>Fashionia - Order Tracking</header>

<div class="container">

    <h2>Track Your Order</h2>

    <p>Order Number:</p>
    <p class="order-number">
        <?php echo htmlspecialchars($order["order_number"]); ?>
    </p>

    <p>Order Date:
        <?php echo date("d M Y", strtotime($order["created_at"])); ?>
    </p>

    <h3>Order Status: <?php echo htmlspecialchars($order["order_status"]); ?></h3>

    <div class="tracking">

        <?php foreach ($steps as $index => $step) { ?>

            <div class="step <?php echo ($index <= $status_index) ? 'active' : ''; ?>">

                <div class="circle">
                    <?php echo ($index <= $status_index) ? '✓' : ($index + 1); ?>
                </div>

                <?php echo $step; ?>

            </div>

        <?php } ?>

    </div>

    <a href="my_orders.php" class="button">Back to My Orders</a>

</div>
<?php include "footer.php"; ?>
</body>
</html>
