<?php
/**
 * Shared Admin Layout
 * Expected variables: $pageTitle, $activeMenu, $searchAction (optional), $searchPlaceholder (optional), $searchValue (optional), $content
 */
$pageTitle = $pageTitle ?? t('admin.panel_title');
$activeMenu = $activeMenu ?? 'overview';
$adminUser = current_user();
$flashes = $data['flashes'] ?? get_flashes();
$searchAction = $searchAction ?? '';
$searchPlaceholder = $searchPlaceholder ?? t('admin.search_placeholder');
$searchValue = (string) ($searchValue ?? ($data['filters']['search'] ?? ''));

$navItems = [
    'overview' => ['label' => t('admin.nav.overview'), 'href' => 'dashboard.php'],
    'products' => ['label' => t('admin.nav.products'), 'href' => 'products.php'],
    'orders' => ['label' => t('admin.nav.orders'), 'href' => 'orders.php'],
    'delivery' => ['label' => t('admin.nav.delivery'), 'href' => 'logistics.php'],
    'inventory' => ['label' => t('admin.nav.inventory'), 'href' => 'inventory.php'],
    'sales_profit' => ['label' => t('admin.nav.sales_profit'), 'href' => 'sales_profit.php'],
    'marketing' => ['label' => t('admin.nav.marketing'), 'href' => 'marketing.php'],
    'customers' => ['label' => t('admin.nav.customers'), 'href' => 'customers.php'],
    'reviews' => ['label' => t('admin.nav.reviews'), 'href' => 'reviews.php'],
];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Fashionia Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-shell">
  <button class="admin-drawer-scrim" type="button" data-admin-close aria-label="<?= e(t('common.close_menu')) ?>"></button>
  <aside class="admin-sidebar">
    <a class="admin-brand" href="dashboard.php"><img src="../img/logo-fashionia.svg" alt="Fashionia"><span><?= e(t('admin.badge')) ?></span></a>
    <button class="admin-drawer-close" type="button" data-admin-close aria-label="<?= e(t('common.close_menu')) ?>">&times;</button>
    <p class="admin-nav-label"><?= e(t('admin.workspace')) ?></p>
    <?php foreach ($navItems as $key => $item): ?>
      <a href="<?= e($item['href']) ?>" class="<?= $activeMenu === $key ? 'active' : '' ?>">
        <?= e($item['label']) ?>
      </a>
    <?php endforeach; ?>
    <hr>
    <a href="store_preview.php" class="<?= $activeMenu === 'store_preview' ? 'active' : '' ?>"><span aria-hidden="true">↗</span> <?= e(t('admin.nav.view_store')) ?></a>
    <a href="../logout.php"><?= e(t('admin.nav.logout')) ?></a>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button class="admin-menu-toggle" type="button" data-admin-open aria-label="<?= e(t('common.open_menu')) ?>">☰</button>
      <h1><?= e($pageTitle) ?></h1>
      <?php if ($searchAction !== ''): ?>
        <form method="GET" action="<?= e($searchAction) ?>" style="display:flex;gap:8px;max-width:340px;width:100%;">
          <input type="text" name="search" value="<?= e($searchValue) ?>" placeholder="<?= e($searchPlaceholder) ?>">
          <button type="submit" class="btn"><?= e(t('common.search')) ?></button>
        </form>
      <?php endif; ?>
      <?= language_switcher() ?>
      <div>
        <strong><?= e($adminUser['full_name'] ?? 'Admin') ?></strong>
        <span class="badge badge-active"><?= e(t('admin.badge')) ?></span>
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
