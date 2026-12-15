
<?php
session_start();
require_once "../config/database.php";

// Only admins can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

// Get orders and delivery information
$sql = "SELECT 
            orders.order_id,
            orders.order_number,
            orders.total_amount,
            orders.order_status,
            orders.created_at,
            users.full_name,
            addresses.recipient_name,
            addresses.phone,
            addresses.full_address,
            addresses.city
        FROM orders
        JOIN users ON orders.user_id = users.user_id
        LEFT JOIN addresses ON orders.address_id = addresses.address_id
        ORDER BY orders.created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error retrieving orders: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fashionia Logistics Management</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff5f7;
            padding: 25px;
        }

        h1 {
            color: #800020;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 20px;
        }

        th {
            background: #800020;
            color: white;
            padding: 12px;
        }

        td {
            padding: 10px;
            border: 1px solid #ddd;
        }

        tr:nth-child(even) {
            background: #fff0f3;
        }

        .status {
            font-weight: bold;
            color: #800020;
        }

        a {
            color: #800020;
        }
    </style>
</head>

<body>

<h1>Fashionia Logistics Management</h1>
<p>Manage customer deliveries and order shipments.</p>

<table>
    <tr>
        <th>Order Number</th>
        <th>Customer</th>
        <th>Recipient</th>
        <th>Phone</th>
        <th>Delivery Address</th>
        <th>Order Date</th>
        <th>Order Status</th>
    </tr>

    <?php while ($order = mysqli_fetch_assoc($result)) { ?>
        <tr>
            <td><?php echo htmlspecialchars($order["order_number"]); ?></td>
            <td><?php echo htmlspecialchars($order["full_name"]); ?></td>
            <td><?php echo htmlspecialchars($order["recipient_name"] ?? "N/A"); ?></td>
            <td><?php echo htmlspecialchars($order["phone"] ?? "N/A"); ?></td>
            <td>
                <?php
                echo htmlspecialchars(
                    ($order["full_address"] ?? "") . ", " .
                    ($order["city"] ?? "")
                );
                ?>
            </td>
            <td><?php echo htmlspecialchars($order["created_at"]); ?></td>
            <td class="status">
                <?php echo htmlspecialchars($order["order_status"]); ?>
            </td>
        </tr>
    <?php } ?>
</table>

<br>

<a href="dashboard.php">Back to Dashboard</a>
<?php include "../footer.php"; ?>
</body>
</html>
