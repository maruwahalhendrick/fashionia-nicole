<?php
session_start();

include("../config/database.php");

// Check admin access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

// Check form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = (int) $_POST["product_id"];
    $stock = (int) $_POST["stock"];

    if ($product_id <= 0 || $stock < 0) {
        die("Invalid product or stock quantity.");
    }

    $stmt = mysqli_prepare($conn, 
        "UPDATE products SET stock = ? WHERE product_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "ii", $stock, $product_id);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header("Location: inventory.php?updated=1");
    exit();

} else {
    header("Location: inventory.php");
    exit();
}
?>