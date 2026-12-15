<?php
session_start();

include("../config/database.php");

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// Check if user is an admin
if ($_SESSION["role"] !== "admin") {
    header("Location: ../index.php");
    exit();
}

// Get all products
$query = "SELECT * FROM products ORDER BY product_id DESC";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Error retrieving products: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fashionia Inventory</title>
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
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #800020;
            color: white;
        }

        .low-stock {
            color: red;
            font-weight: bold;
        }

        .available {
            color: green;
            font-weight: bold;
        }

        .out-stock {
            color: darkred;
            font-weight: bold;
        }
        
        .stock-alert {
    background: #ffe4e8;
    border-left: 5px solid #800020;
    padding: 15px;
    margin: 20px 0;
    border-radius: 8px;
}

.stock-alert h3 {
    color: #800020;
    margin-top: 0;
}

.stock-alert p {
    font-weight: bold;
    margin: 8px 0;
}.summary-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin: 20px 0;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    border-left: 5px solid #800020;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.summary-card h3 {
    color: #800020;
    font-size: 16px;
}

.summary-card p {
    font-size: 28px;
    font-weight: bold;
    color: #800020;
    margin: 10px 0 0;
}
    </style>
</head>
<body>

<h1>Fashionia Inventory Management</h1>
<p>Monitor your products and available stock.</p>

<?php
$low_stock_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE stock > 0 AND stock <= 5");
$low_stock_data = mysqli_fetch_assoc($low_stock_query);
$low_stock_count = $low_stock_data['total'];

$out_stock_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE stock = 0");
$out_stock_data = mysqli_fetch_assoc($out_stock_query);
$out_stock_count = $out_stock_data['total'];
$summary_query = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(stock), 0) AS total_stock
    FROM products
");

$summary_data = mysqli_fetch_assoc($summary_query);

$total_products = $summary_data['total_products'];
$total_stock = $summary_data['total_stock'];
?>
<div class="summary-cards">
    <div class="summary-card">
        <h3>Total Products</h3>
        <p><?php echo $total_products; ?></p>
    </div>

    <div class="summary-card">
        <h3>Total Stock Units</h3>
        <p><?php echo $total_stock; ?></p>
    </div>

    <div class="summary-card">
        <h3>Low Stock Products</h3>
        <p><?php echo $low_stock_count; ?></p>
    </div>

    <div class="summary-card">
        <h3>Out of Stock Products</h3>
        <p><?php echo $out_stock_count; ?></p>
    </div>
</div>
<div class="stock-alert">
    <h3>Inventory Alerts</h3>
    <p>Low Stock Products: <?php echo $low_stock_count; ?></p>
    <p>Out of Stock Products: <?php echo $out_stock_count; ?></p>
</div>

<table>
<tr>
    <th>Product ID</th>
    <th>Product Name</th>
    <th>Price</th>
    <th>Stock</th>
    <th>Stock Status</th>
    <th>Action</th>
</tr>

    <?php while ($product = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?php echo $product['product_id']; ?></td>
        <td><?php echo htmlspecialchars($product['product_name']); ?></td>
        <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
        <td><?php echo $product['stock']; ?></td>
        <td>
            <?php if ($product['stock'] == 0) { ?>
    <span class="out-stock">Out of Stock</span>

<?php } elseif ($product['stock'] <= 5) { ?>
    <span class="low-stock">Low Stock</span>

<?php } else { ?>
    <span class="available">In Stock</span>
<?php } ?>
</td>

<td>
    <form action="update_stock.php" method="POST">
        <input type="hidden" name="product_id"
               value="<?php echo $product['product_id']; ?>">

        <input type="number" name="stock"
               value="<?php echo $product['stock']; ?>"
               min="0" required>

        <button type="submit">Update Stock</button>
    </form>
</td>

</tr>
    <?php } ?>

</table>

<br>
<a href="dashboard.php">Back to Dashboard</a>
<?php include "../footer.php"; ?>
</body>
</html>