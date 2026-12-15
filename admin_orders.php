
<?php
session_start();
require_once "config/database.php";

// Only administrators can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $order_id = (int) ($_POST["order_id"] ?? 0);
    $new_status = $_POST["order_status"] ?? "";

    $allowed_statuses = [
        "Pending",
        "Processing",
        "Shipped",
        "Delivered"
    ];

    if ($order_id > 0 && in_array($new_status, $allowed_statuses, true)) {

        $sql = "UPDATE orders SET order_status = ? WHERE order_id = ?";
        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Order status updated successfully!";
        } else {
            $message = "Unable to update order status.";
        }

        mysqli_stmt_close($stmt);
    }
}

// Retrieve all customer orders
$sql = "SELECT orders.order_id,
               orders.order_number,
               orders.total_amount,
               orders.order_status,
               orders.created_at,
               users.full_name,
               users.email
        FROM orders
        INNER JOIN users ON orders.user_id = users.user_id
        ORDER BY orders.created_at DESC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Fashionia - Admin Orders</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    margin: 0;
}

header {
    background: #ee4d2d;
    color: white;
    padding: 22px 5%;
}

header h1 {
    margin: 0;
}

.container {
    width: 90%;
    margin: 35px auto;
}

.table-container {
    background: white;
    padding: 20px;
    border-radius: 10px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #fff0ec;
    color: #333;
}

select {
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    background: #ee4d2d;
    color: white;
    border: none;
    padding: 9px 13px;
    border-radius: 5px;
    cursor: pointer;
}

.message {
    color: green;
    font-weight: bold;
}
</style>
</head>

<body>

<header>
    <h1>Fashionia - Admin Order Management</h1>
</header>

<div class="container">

    <h2>Customer Orders</h2>

    <?php if ($message !== "") { ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <div class="table-container">

        <table>
            <tr>
                <th>Order Number</th>
                <th>Customer</th>
                <th>Email</th>
                <th>Total Amount</th>
                <th>Order Date</th>
                <th>Status</th>
                <th>Update</th>
            </tr>

            <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                <?php while ($order = mysqli_fetch_assoc($result)) { ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($order["order_number"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["full_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["email"]); ?>
                        </td>

                        <td>
                            Rp <?php echo number_format($order["total_amount"], 0, ",", "."); ?>
                        </td>

                        <td>
                            <?php echo date("d M Y", strtotime($order["created_at"])); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["order_status"]); ?>
                        </td>

                        <td>
                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="order_id"
                                    value="<?php echo (int) $order["order_id"]; ?>"
                                >

                                <select name="order_status" required>
                                    <?php
                                    $statuses = [
                                        "Pending",
                                        "Processing",
                                        "Shipped",
                                        "Delivered"
                                    ];

                                    foreach ($statuses as $status) {
                                    ?>
                                        <option
                                            value="<?php echo $status; ?>"
                                            <?php echo ($order["order_status"] === $status) ? "selected" : ""; ?>
                                        >
                                            <?php echo $status; ?>
                                        </option>
                                    <?php } ?>
                                </select>

                                <button type="submit">Update</button>

                            </form>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="7">No customer orders found.</td>
                </tr>

            <?php } ?>

        </table>

    </div>

</div>
<div style="padding: 20px;">
    <a href="admin/dashboard.php">Back to Dashboard</a>
</div>
<?php include "footer.php"; ?>
</body>
</html>
