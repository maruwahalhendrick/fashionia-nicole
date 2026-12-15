
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
require_once "../config/database.php";

// Check admin login
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

$admin_name = $_SESSION["full_name"];
$message = "";
$error = "";

// Create a new promotion
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["add_promotion"])) {

    $promotion_name = trim($_POST["promotion_name"]);
    $description = trim($_POST["description"]);
    $discount_type = $_POST["discount_type"];
    $discount_value = (float) $_POST["discount_value"];
    $start_date = $_POST["start_date"];
    $end_date = $_POST["end_date"];

    if (
        $promotion_name === "" ||
        !in_array($discount_type, ["percentage", "fixed"], true) ||
        $discount_value <= 0 ||
        ($discount_type === "percentage" && $discount_value > 100) ||
        $start_date === "" ||
        $end_date === "" ||
        $end_date < $start_date
    ) {
        $error = "Please enter valid promotion information.";
    } else {
        $sql = "INSERT INTO promotions
                (promotion_name, description, discount_type,
                 discount_value, start_date, end_date)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sssdss",
            $promotion_name,
            $description,
            $discount_type,
            $discount_value,
            $start_date,
            $end_date
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: marketing.php?success=1");
            exit();
        } else {
            $error = "Unable to create promotion.";
            mysqli_stmt_close($stmt);
        }
    }
}

// Display success message
if (isset($_GET["success"])) {
    $message = "Promotion created successfully!";
}

// Get all promotions
$sql = "SELECT * FROM promotions ORDER BY promotion_id DESC";
$promotions = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Fashionia - Marketing Management</title>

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
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #5b2438;
    color: white;
    position: fixed;
    padding: 30px 20px;
    overflow-y: auto;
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

.sidebar a:hover,
.sidebar a.active {
    background: #85445b;
}

.main-content {
    margin-left: 250px;
    padding: 35px;
}

.topbar {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.section {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.section h2 {
    color: #85445b;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

input, select, textarea {
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    width: 100%;
}

textarea {
    resize: vertical;
    min-height: 90px;
}

button {
    background: #5b2438;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #85445b;
}

.message {
    background: #e6f4ea;
    color: #216e39;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #fde8e7;
    color: #b42318;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #f8edf1;
    color: #5b2438;
}

.status {
    background: #e6f4ea;
    color: #216e39;
    padding: 6px 10px;
    border-radius: 15px;
    font-size: 12px;
}

@media (max-width: 800px) {
    .sidebar {
        width: 190px;
    }

    .main-content {
        margin-left: 190px;
        padding: 20px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    table {
        font-size: 13px;
    }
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
    <a href="marketing.php" class="active">Marketing Management</a>
    <a href="../index.php">View Store</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main-content">

    <div class="topbar">
        <h2>Marketing Management</h2>
        <p>Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</p>
    </div>

    <h2 style="margin-bottom: 20px;">Promotion Management</h2>

    <?php if ($message !== "") { ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <?php if ($error !== "") { ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <div class="section">

        <h2>Create New Promotion</h2>

        <form method="POST" action="marketing.php">

            <div class="form-grid">

                <div class="form-group">
                    <label>Promotion Name</label>
                    <input type="text" name="promotion_name"
                           placeholder="Example: Summer Sale" required>
                </div>

                <div class="form-group">
                    <label>Discount Type</label>
                    <select name="discount_type" required>
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed Amount (Rp)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Discount Value</label>
                    <input type="number" name="discount_value"
                           min="0.01" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" required>
                </div>

                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" required>
                </div>

                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description"
                        placeholder="Describe this promotion..."></textarea>
                </div>

                <div class="form-group full">
                    <button type="submit" name="add_promotion">
                        Create Promotion
                    </button>
                </div>

            </div>

        </form>

    </div>

    <div class="section">

        <h2>Existing Promotions</h2>

        <div style="overflow-x:auto;">

            <table>
                <tr>
                    <th>ID</th>
                    <th>Promotion Name</th>
                    <th>Discount</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                </tr>

                <?php if (mysqli_num_rows($promotions) > 0) { ?>

                    <?php while ($promotion = mysqli_fetch_assoc($promotions)) { ?>

                        <tr>
                            <td><?php echo (int) $promotion["promotion_id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($promotion["promotion_name"]); ?>
                            </td>

                            <td>
                                <?php
                                if ($promotion["discount_type"] === "percentage") {
                                    echo htmlspecialchars($promotion["discount_value"]) . "%";
                                } else {
                                    echo "Rp " . number_format($promotion["discount_value"], 0, ',', '.');
                                }
                                ?>
                            </td>

                            <td><?php echo htmlspecialchars($promotion["start_date"]); ?></td>

                            <td><?php echo htmlspecialchars($promotion["end_date"]); ?></td>

                            <td>
                                <span class="status">
                                    <?php echo htmlspecialchars($promotion["status"]); ?>
                                </span>
                            </td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6">No promotions have been created yet.</td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
