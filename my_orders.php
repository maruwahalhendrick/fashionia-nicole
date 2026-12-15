
<?php
session_start();
require_once "config/database.php";

// Make sure customer is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

// Get customer's orders and purchased products
$sql = "SELECT
            o.order_id,
            o.order_number,
            o.total_amount,
            o.order_status,
            o.created_at,
            oi.order_item_id,
            oi.product_name,
            oi.quantity,
            oi.price,
            oi.selected_size,
            oi.selected_color
        FROM orders o
        LEFT JOIN order_items oi
            ON o.order_id = oi.order_id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$orders = [];

while ($row = mysqli_fetch_assoc($result)) {
    $id = $row["order_id"];

    if (!isset($orders[$id])) {
        $orders[$id] = [
            "order_number" => $row["order_number"],
            "total_amount" => $row["total_amount"],
            "order_status" => $row["order_status"],
            "created_at" => $row["created_at"],
            "items" => []
        ];
    }

    if ($row["order_item_id"] !== null) {
        $orders[$id]["items"][] = $row;
    }
}

mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Fashionia - My Orders</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #333;
}

header {
    background: #ee4d2d;
    color: white;
    padding: 22px 7%;
}

header h1 {
    margin: 0;
}

.container {
    max-width: 1000px;
    margin: 35px auto;
    padding: 0 20px;
}

.order-card {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.order-header {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    border-bottom: 1px solid #eee;
    padding-bottom: 15px;
}

.order-number {
    color: #ee4d2d;
    font-weight: bold;
}

.status {
    color: #d97706;
    font-weight: bold;
}

.product {
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.product h3 {
    margin: 0 0 8px;
}

.total {
    text-align: right;
    font-size: 20px;
    font-weight: bold;
    margin-top: 20px;
}

.back-link {
    display: inline-block;
    margin-top: 15px;
    background: #ee4d2d;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 5px;
}

.empty {
    background: white;
    padding: 40px;
    text-align: center;
    border-radius: 10px;
}
</style>
</head>

<body>

<header>
    <h1>Fashionia - My Orders</h1>
</header>

<div class="container">

<h2>My Order History</h2>

<?php if (empty($orders)) { ?>

    <div class="empty">
        <h3>You haven't placed any orders yet.</h3>
        <p>Start shopping with Fashionia today!</p>
        <a class="back-link" href="index.php">
            Continue Shopping
        </a>
    </div>

<?php } else { ?>

    <?php foreach ($orders as $order) { ?>

        <div class="order-card">

            <div class="order-header">
                <div>
                    <p>Order Number</p>
                    <span class="order-number">
                        <?php echo htmlspecialchars($order["order_number"]); ?>
                    </span>
                </div>

                <div>
                    <p>Order Status</p>
                    <span class="status">
                        <?php echo htmlspecialchars($order["order_status"]); ?>
                    </span>
                </div>
            </div>

            <p>
                <strong>Order Date:</strong>
                <?php echo date("d M Y, H:i", strtotime($order["created_at"])); ?>
            </p>

            <h3>Products Ordered</h3>

            <?php foreach ($order["items"] as $item) { ?>

                <div class="product">

                    <h3>
                        <?php echo htmlspecialchars($item["product_name"]); ?>
                    </h3>

                    <p>
                        Quantity:
                        <?php echo (int) $item["quantity"]; ?>
                    </p>

                    <p>
                        Price:
                        Rp <?php echo number_format($item["price"], 0, ",", "."); ?>
                    </p>

                    <?php if (!empty($item["selected_size"])) { ?>
                        <p>Size: <?php echo htmlspecialchars($item["selected_size"]); ?></p>
                    <?php } ?>

                    <?php if (!empty($item["selected_color"])) { ?>
                        <p>Color: <?php echo htmlspecialchars($item["selected_color"]); ?></p>
                    <?php } ?>

                </div>

            <?php } ?>

            <div class="total">
                Total: Rp
                <?php echo number_format($order["total_amount"], 0, ",", "."); ?>
            </div>

<a class="back-link"
   href="track_order.php?order=<?php echo urlencode($order['order_number']); ?>">
    Track Order
</a>

</div>
        </div>

    <?php } ?>

<?php } ?>

<div class="container">
    <a class="back-link" href="index.php">
        Continue Shopping
    </a>
</div>

</div>

</body>
</html>
