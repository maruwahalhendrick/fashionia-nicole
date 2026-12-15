<?php
session_start();
require_once "config/database.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Product not found.");
}

$product_id = (int) $_GET['id'];

$sql = "SELECT * FROM products WHERE product_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    die("Product not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name']); ?> - Fashionia</title>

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
        }

        .container {
            background: white;
            max-width: 1000px;
            margin: 40px auto;
            padding: 30px;
            display: flex;
            gap: 40px;
            border-radius: 10px;
        }

        .product-image {
            width: 45%;
        }

        .product-image img {
            width: 100%;
            max-height: 450px;
            object-fit: contain;
        }

        .product-info {
            flex: 1;
        }

        .price {
            color: #ee4d2d;
            font-size: 26px;
            font-weight: bold;
        }

        .stock {
            margin: 20px 0;
        }

        input {
            padding: 10px;
            width: 60px;
        }

        button {
            background: #ee4d2d;
            color: white;
            border: none;
            padding: 14px 25px;
            cursor: pointer;
            border-radius: 5px;
        }

        @media (max-width: 650px) {
            .container {
                flex-direction: column;
                margin: 15px;
            }

            .product-image {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Fashionia</h1>
</header>

<div class="container">

    <div class="product-image">
        <img src="img/<?php echo htmlspecialchars($product['image']); ?>"
             alt="<?php echo htmlspecialchars($product['product_name']); ?>">
    </div>

    <div class="product-info">

        <h2><?php echo htmlspecialchars($product['product_name']); ?></h2>

        <p class="price">
            Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
        </p>

        <p><?php echo htmlspecialchars($product['description']); ?></p>

        <p class="stock">
            Stock available: <?php echo (int) $product['stock']; ?>
        </p>

        
<form action="add_to_cart.php" method="POST">

    <input type="hidden" name="product_id"
           value="<?php echo $product['product_id']; ?>">

    <label>Quantity:</label>

    <input type="number" name="quantity"
           value="1" min="1"
           max="<?php echo (int) $product['stock']; ?>"
           required>

    <br><br>

    <button type="submit">Add to Cart</button>

</form>


        <p><a href="index.php">Back to Shopping</a></p>

    </div>

</div>

</body>
</html>