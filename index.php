
<?php
session_start();
require_once "config/database.php";
if (!isset($_SESSION["user_id"])) {
    header("Location: welcome.php");
    exit();
}
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

if ($category_id > 0) {
    $products_query = mysqli_query($conn, "SELECT * FROM products WHERE category_id = $category_id ORDER BY product_id DESC");
} else {
    $products_query = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashionia - Online Shopping</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f5f5;
        }

        header {
            background: #5b2438;
            color: white;
            padding: 20px 7%;
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .logo {
            font-size: 30px;
            font-weight: bold;
        }

        .search {
            display: flex;
            flex: 1;
        }

        .search input {
            width: 100%;
            padding: 13px;
            border: none;
            outline: none;
        }

        .search button {
            padding: 13px 25px;
            border: none;
            background: #fff;
            color: #ee4d2d;
            cursor: pointer;
        }

        .links a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
        }

        .hero {
            margin: 25px auto;
            width: 90%;
            background: white;
            padding: 55px 35px;
            border-radius: 8px;
        }

        .hero h1 {
            color: #5b2438;
            font-size: 36px;
            margin-bottom: 15px;
        }

        .categories, .products {
            width: 90%;
            margin: 30px auto;
        }

        .category-list {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .category {
            background: white;
            padding: 25px;
            border-radius: 8px;
            flex: 1;
            min-width: 130px;
            text-align: center;
        }

        .product-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .product {
            background: white;
            padding: 20px;
            border-radius: 8px;
        }

        .product h3 {
            margin: 12px 0;
        }

        .price {
            color: #ee4d2d;
            font-weight: bold;
        }

        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 25px;
            margin-top: 50px;
        }
        .product {
    overflow: hidden;
}

.product img {
    width: 100%;
    height: 220px;
    object-fit: contain;
    display: block;
    border-radius: 8px;
}
    </style>
</head>

<body>

<header>
    <div class="navbar">
        <div class="logo">Fashionia</div>

        <form class="search" action="index.php" method="GET">
            <input type="text" name="search"
                   placeholder="Search for fashion products...">
            <button type="submit">Search</button>
        </form>

        <div class="links">
    <?php if (isset($_SESSION["user_id"])): ?>
        <a href="my_orders.php">My Orders</a>
        <a href="cart.php">Shopping Cart</a>
        <a href="logout.php">Logout</a>
    <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    <?php endif; ?>
</div>
        </div>
    </div>
</header>

<section class="hero">
    <h1>Welcome to Fashionia!</h1>
    <p>Discover your style. Shop your favourite fashion products.</p>
</section>

<section class="categories">
    <h2>Shop by Categories</h2>

    <div class="category-list">
        <a href="index.php" class="category">🏠 All Products</a>
        <a href="index.php?category=1" class="category">👗 Women</a>
        <a href="index.php?category=2" class="category">👔 Men</a>
        <a href="index.php?category=3" class="category">👠 Shoes</a>
        <a href="index.php?category=4" class="category">👜 Bags</a>
        <a href="index.php?category=5" class="category">💍 Accessories</a>
    </div>
</section>


<section class="products">
    <h2>Featured Products</h2>

    <div class="product-list">
<?php
while ($product = mysqli_fetch_assoc($products_query)) {
?>
    <div class="product">
    <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="product-link">
        <img src="img/<?php echo htmlspecialchars($product['image']); ?>" alt="Product">
        <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
        <p><?php echo htmlspecialchars($product['description']); ?></p>
        <p class="price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
    </a>
</div>
<?php
}
?>

    </div>
</section>


<?php include "footer.php"; ?>

</body>
</html>
