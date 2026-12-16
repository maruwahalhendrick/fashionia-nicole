<?php
/**
 * Shared Admin Layout — Owned by Frontend Dev
 * Expected variables: $pageTitle, $activeMenu, $searchAction (optional), $searchPlaceholder (optional), $searchValue (optional), $content
 */
$pageTitle = $pageTitle ?? 'Admin Panel';
$activeMenu = $activeMenu ?? 'overview';
$adminUser = current_user();
$flashes = $data['flashes'] ?? get_flashes();
$searchAction = $searchAction ?? '';
$searchPlaceholder = $searchPlaceholder ?? 'Cari...';
$searchValue = (string) ($searchValue ?? ($data['filters']['search'] ?? ''));

$navItems = [
    'overview' => ['label' => 'Overview', 'href' => 'dashboard.php'],
    'products' => ['label' => 'Products', 'href' => 'products.php'],
    'orders' => ['label' => 'Orders', 'href' => 'orders.php'],
    'delivery' => ['label' => 'Delivery', 'href' => 'logistics.php'],
    'inventory' => ['label' => 'Inventory', 'href' => 'inventory.php'],
    'sales_profit' => ['label' => 'Sales & Profit', 'href' => 'sales_profit.php'],
    'marketing' => ['label' => 'Marketing', 'href' => 'marketing.php'],
    'customers' => ['label' => 'Customers', 'href' => 'customers.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Fashionia Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-shell">
  <button class="admin-drawer-scrim" type="button" data-admin-close aria-label="Tutup menu"></button>
  <aside class="admin-sidebar">
    <a class="admin-brand" href="dashboard.php"><img src="../img/logo-fashionia.svg" alt="Fashionia"><span>ADMIN</span></a>
    <button class="admin-drawer-close" type="button" data-admin-close aria-label="Tutup menu">&times;</button>
    <p class="admin-nav-label">WORKSPACE</p>
    <?php foreach ($navItems as $key => $item): ?>
      <a href="<?= e($item['href']) ?>" class="<?= $activeMenu === $key ? 'active' : '' ?>">
        <?= e($item['label']) ?>
      </a>
    <?php endforeach; ?>
    <hr>
    <a href="store_preview.php" class="<?= $activeMenu === 'store_preview' ? 'active' : '' ?>"><span aria-hidden="true">↗</span> View Store</a>
    <a href="../logout.php">Logout</a>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button class="admin-menu-toggle" type="button" data-admin-open aria-label="Buka menu">☰</button>
      <h1><?= e($pageTitle) ?></h1>
      <?php if ($searchAction !== ''): ?>
        <form method="GET" action="<?= e($searchAction) ?>" style="display:flex;gap:8px;max-width:340px;width:100%;">
          <input type="text" name="search" value="<?= e($searchValue) ?>" placeholder="<?= e($searchPlaceholder) ?>">
          <button type="submit" class="btn">Cari</button>
        </form>
      <?php endif; ?>
      <div>
        <strong><?= e($adminUser['full_name'] ?? 'Admin') ?></strong>
        <span class="badge badge-active">Admin</span>
      </div>
    </header>

    <main class="admin-content">
      <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message'] ?? '') ?></div>
      <?php endforeach; ?>

      <?= $content ?? '' ?>
    </main>
  </div>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>
