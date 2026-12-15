<?php
$pageTitle = $pageTitle ?? 'Fashionia';
$searchValue = (string) ($data['filters']['search'] ?? '');
$cartCount = (int) ($data['cart_count'] ?? 0);
$user = current_user();
$flashes = $data['flashes'] ?? get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Fashionia</title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<header class="store-header">
  <div class="store-nav">
    <a class="store-brand" href="index.php">Fashionia</a>
    <form class="store-search" action="index.php" method="GET">
      <input type="text" name="search" value="<?= e($searchValue) ?>" placeholder="Cari produk fashion...">
      <button type="submit">Cari</button>
    </form>
    <nav class="store-links">
      <?php if ($user): ?>
        <a href="my_orders.php">My Orders</a>
        <a href="track_order.php">Track Order</a>
        <a href="cart.php">Cart<?= $cartCount > 0 ? ' (' . $cartCount . ')' : '' ?></a>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="admin/dashboard.php">Admin</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
  <?php foreach ($flashes as $flash): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message'] ?? '') ?></div>
  <?php endforeach; ?>
