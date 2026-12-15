<?php
session_start();
require_once "../config/database.php";

// Check admin login
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

$admin_name = $_SESSION["full_name"];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashionia Admin Dashboard</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            
    background: #fdf5f5;
    color: #3d202b;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
        

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #5b2438;
            color: white;
            position: fixed;
            padding: 30px 20px;
        }

        .sidebar h2 {
            margin-bottom: 40px;
            text-align: center;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
        }

        .sidebar a:hover {
            background: #85445b;
        }

        .main-content {
    margin-left: 250px;
    padding: 35px;
    flex: 1;
}

        .topbar {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .card h3 {
            margin-bottom: 12px;
            color: #85445b;
        }

        .card p {
            color: #777;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>Fashionia</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="../admin_orders.php">Manage Orders</a>
    <a href="inventory.php">Inventory Management</a>
    <a href="logistics.php">Logistics Management</a>
    <a href="../index.php">View Store</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main-content">

    <div class="topbar">
        <h2>Admin Dashboard</h2>
        <p>Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</p>
    </div>

    <h2>Dashboard Overview</h2>

    <div class="cards">

        <div class="card">
    <h3>Products</h3>
    <p>Manage your Fashionia products and product listings.</p>
    <a href="products.php">Manage Products</a>
</div>

        <div class="card">
            <h3>Customers</h3>
            <p>View and manage registered customers.</p>
        </div>

        <div class="card">
            <h3>Orders</h3>
            <p>View customer orders and update order statuses.</p>
            <a href="../admin_orders.php">Manage Orders</a>
        </div>

        <div class="card">
    <h3>Inventory</h3>
    <p>Monitor product availability and stock information.</p>
    <a href="inventory.php">Manage Inventory</a>
</div>

    </div>

</div>
<?php include "../footer.php"; ?>

</body>
</html>