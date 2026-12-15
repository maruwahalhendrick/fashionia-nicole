
<?php
session_start();
require_once "../config/database.php";

// Only administrators can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

$message = "";

// Add a new product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_id = (int) $_POST["category_id"];
    $product_name = trim($_POST["product_name"]);
    $description = trim($_POST["description"]);
    $price = (float) $_POST["price"];
    $stock = (int) $_POST["stock"];

    $image = "";

    $sql = "INSERT INTO products
            (category_id, product_name, description, price, stock, image)
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "issdis",
        $category_id,
        $product_name,
        $description,
        $price,
        $stock,
        $image
    );

    if (mysqli_stmt_execute($stmt)) {
        $message = "Product added successfully!";
    } else {
        $message = "Error adding product.";
    }

    mysqli_stmt_close($stmt);
}
?>
