<?php
$pageTitle = $pageTitle ?? 'Fashionia';
$searchValue = (string) ($data['filters']['search'] ?? '');
$cartCount = (int) ($data['cart_count'] ?? 0);
$user = current_user();
$isAdmin = $user !== null && ($user['role'] ?? '') === 'admin';
$flashes = $data['flashes'] ?? get_flashes();
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Fashionia</title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body<?= ($user && !$isAdmin) ? ' data-wishlist-user="' . (int) $user['user_id'] . '" data-csrf-token="' . e(csrf_token()) . '"' : '' ?>>
<header class="store-header<?= $isAdmin ? ' store-header-admin' : '' ?>">
  <div class="store-nav">
    <a class="store-brand" href="index.php" aria-label="<?= e(t('header.home_aria')) ?>"><img src="img/logo-fashionia.svg" alt="Fashionia"></a>
    <?php if ($isAdmin): ?>
      <div class="store-admin-bar">
        <?= language_switcher() ?>
        <a class="store-admin-back" href="admin/dashboard.php"><?= e(t('nav.back_admin')) ?></a>
      </div>
    <?php else: ?>
      <form class="store-search" action="index.php" method="GET" autocomplete="off">
        <input id="store-search-input" type="text" name="search" value="<?= e($searchValue) ?>" placeholder="<?= e(t('search.placeholder')) ?>" aria-label="<?= e(t('search.placeholder')) ?>" aria-autocomplete="list" aria-controls="search-suggestions">
        <button type="submit"><?= e(t('search.button')) ?></button>
        <div id="search-suggestions" class="search-suggestions" role="listbox" hidden></div>
      </form>
      <nav class="store-links">
        <?php if ($user): ?>
          <a href="cart.php"><?= e(t('nav.cart')) ?><?= $cartCount > 0 ? ' <span class="cart-count">' . $cartCount . '</span>' : '' ?></a>
          <details class="account-menu">
            <summary><?= e(t('nav.account')) ?></summary>
            <div class="account-dropdown">
              <a href="wishlist.php"><?= e(t('nav.wishlist')) ?></a>
              <a href="my_orders.php"><?= e(t('nav.my_orders')) ?></a>
              <a href="reviews.php"><?= e(t('nav.my_reviews')) ?></a>
              <a href="track_order.php"><?= e(t('nav.track_order')) ?></a>
              <a href="logout.php"><?= e(t('nav.logout')) ?></a>
            </div>
          </details>
        <?php else: ?>
          <a href="track_order.php"><?= e(t('nav.track_order')) ?></a>
          <a href="login.php"><?= e(t('nav.login')) ?></a>
          <a class="store-link-cta" href="register.php"><?= e(t('nav.register')) ?></a>
        <?php endif; ?>
        <?= language_switcher() ?>
      </nav>
    <?php endif; ?>
  </div>
  <?php if (!$isAdmin): ?>
    <?php
      $headerCategories = $data['categories'] ?? (isset($conn) ? get_store_categories($conn) : []);
      $activeHeaderCat = (int) ($data['filters']['category'] ?? 0);
      $genderActive = strtolower(trim((string) ($data['filters']['gender'] ?? '')));
    ?>
    <nav class="gender-nav" aria-label="<?= e(t('catalog.category_nav_aria')) ?>">
      <a class="<?= ($activeHeaderCat === 0 && $genderActive === '') ? 'active' : '' ?>" href="index.php"><?= e(t('catalog.all_products')) ?></a>
      <?php foreach ($headerCategories as $hCat): ?>
        <?php
          $hCid = (int) $hCat['category_id'];
          $hNameLow = strtolower(trim((string) $hCat['category_name']));
          $isCatActive = $activeHeaderCat === $hCid || ($genderActive !== '' && $genderActive === $hNameLow);
        ?>
        <a class="<?= $isCatActive ? 'active' : '' ?>" href="index.php?category=<?= $hCid ?>"><?= e(category_label((string) $hCat['category_name'])) ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
</header>
<main class="container">
  <?php foreach ($flashes as $flash): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message'] ?? '') ?></div>
  <?php endforeach; ?>
