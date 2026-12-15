
<?php
session_start();
require_once "config/database.php";

// Make sure the customer is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Find the customer's cart
$sql = "SELECT cart_id FROM carts WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$cart = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Create a cart if the customer does not have one
if (!$cart) {
    $sql = "INSERT INTO carts (user_id) VALUES (?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $cart_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
} else {
    $cart_id = $cart["cart_id"];
}

// Get all products in the cart
$sql = "SELECT cart_items.*, products.product_name,
        products.price, products.image, products.stock
        FROM cart_items
        JOIN products ON cart_items.product_id = products.product_id
        WHERE cart_items.cart_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $cart_id);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);

$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fashionia - Shopping Cart</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f5f5f5;
}

header {
    background: #ee4d2d;
    color: white;
    padding: 20px 7%;
}

header h1 {
    margin: 0;
}

.container {
    max-width: 1100px;
    margin: 40px auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
}

.cart-item {
    display: flex;
    align-items: center;
    gap: 25px;
    padding: 20px 0;
    border-bottom: 1px solid #ddd;
}

.cart-item img {
    width: 120px;
    height: 130px;
    object-fit: contain;
}

.product-info {
    flex: 1;
}

.price {
    color: #ee4d2d;
    font-weight: bold;
}

.quantity-form {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 15px 0;
    flex-wrap: wrap;
}

.quantity-form input {
    width: 75px;
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

.update-btn {
    background: #ee4d2d;
    color: white;
    border: none;
    padding: 9px 15px;
    border-radius: 5px;
    cursor: pointer;
}

.remove-btn {
    background: #555;
    color: white;
    border: none;
    padding: 9px 15px;
    border-radius: 5px;
    cursor: pointer;
}

.update-btn:hover {
    background: #d84326;
}

.remove-btn:hover {
    background: #333;
}

.message {
    padding: 12px;
    margin: 15px 0;
    border-radius: 5px;
    background: #e6f4ea;
    color: #216e39;
}

.error {
    background: #fde8e7;
    color: #b42318;
}

.total {
    text-align: right;
    font-size: 22px;
    font-weight: bold;
    margin-top: 30px;
}

.checkout {
    display: inline-block;
    background: #ee4d2d;
    color: white;
    padding: 14px 25px;
    text-decoration: none;
    border-radius: 5px;
    margin-top: 15px;
}

.empty {
    text-align: center;
    padding: 50px;
}

@media (max-width: 600px) {
    .container {
        margin: 15px;
        padding: 20px;
    }

    .cart-item {
        align-items: flex-start;
        gap: 15px;
    }

    .cart-item img {
        width: 90px;
        height: 110px;
    }
}
</style>
</head>

<body>

<header>
    <h1>Fashionia - My Shopping Cart</h1>
</header>

<div class="container">

<h2>Shopping Cart</h2>

<?php if (isset($_GET["updated"])) { ?>
    <div class="message">Your cart quantity has been updated successfully!</div>
<?php } ?>

<?php if (isset($_GET["removed"])) { ?>
    <div class="message">Product has been removed from your cart!</div>
<?php } ?>

<?php if (isset($_GET["error"]) && $_GET["error"] === "stock") { ?>
    <div class="message error">
        Sorry, the requested quantity exceeds the available stock.
    </div>
<?php } ?>

<?php if (mysqli_num_rows($items) > 0) { ?>

    <?php while ($item = mysqli_fetch_assoc($items)) {
        $subtotal = $item["price"] * $item["quantity"];
        $total += $subtotal;
    ?>

    <div class="cart-item">

        <img src="img/<?php echo htmlspecialchars($item['image']); ?>"
             alt="Product">

        <div class="product-info">

            <h3><?php echo htmlspecialchars($item["product_name"]); ?></h3>

            <p class="price">
                Rp <?php echo number_format($item["price"], 0, ',', '.'); ?>
            </p>

            <p>
                Subtotal: Rp
                <?php echo number_format($subtotal, 0, ',', '.'); ?>
            </p>

            <p>Size: <?php echo htmlspecialchars($item["selected_size"] ?? "-"); ?></p>

            <p>Color: <?php echo htmlspecialchars($item["selected_color"] ?? "-"); ?></p>

            <p>Available stock: <?php echo (int) $item["stock"]; ?></p>

            <!-- Update Quantity -->
            <form action="update_cart.php" method="POST" class="quantity-form">

                <input type="hidden" name="cart_item_id"
                       value="<?php echo (int) $item['cart_item_id']; ?>">

                <label>Quantity:</label>

                <input type="number"
                       name="quantity"
                       value="<?php echo (int) $item['quantity']; ?>"
                       min="1"
                       max="<?php echo (int) $item['stock']; ?>"
                       required
                       <?php echo ((int) $item["stock"] < 1) ? "disabled" : ""; ?>>

                <button type="submit" class="update-btn"
                        <?php echo ((int) $item["stock"] < 1) ? "disabled" : ""; ?>>
                    Update
                </button>

            </form>

            <!-- Remove Product -->
            <form action="remove_from_cart.php" method="POST"
                  onsubmit="return confirm('Are you sure you want to remove this product?');">

                <input type="hidden" name="cart_item_id"
                       value="<?php echo (int) $item['cart_item_id']; ?>">

                <button type="submit" class="remove-btn">
                    Remove Item
                </button>

            </form>

            <?php if ((int) $item["stock"] < 1) { ?>
                <p class="error">This product is currently out of stock. Please remove it.</p>
            <?php } ?>

        </div>

    </div>

    <?php } ?>

    <div class="total">
        Total: Rp <?php echo number_format($total, 0, ',', '.'); ?>
    </div>

    <a href="checkout.php" class="checkout">Proceed to Checkout</a>

<?php } else { ?>

    <div class="empty">
        <h3>Your shopping cart is empty.</h3>
        <p>Start shopping and add your favourite products!</p>
        <a href="index.php">Continue Shopping</a>
    </div>

<?php } ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>

