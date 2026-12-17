<?php
$activeCategory = (int) ($data['filters']['category'] ?? 0);
$search = (string) ($data['filters']['search'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('admin.page.store_preview')) ?></title>
  <link rel="stylesheet" href="../assets/css/store.css">
</head>
<body>
<div class="preview-toolbar">
  <span><strong><?= e(t('admin.preview.heading')) ?></strong><small><?= e(t('admin.preview.description')) ?></small></span>
  <div>
    <div class="preview-switch" role="group" aria-label="<?= e(t('admin.preview.heading')) ?>">
      <button type="button" class="active" data-preview-width="desktop"><?= e(t('admin.preview.desktop')) ?></button>
      <button type="button" data-preview-width="mobile"><?= e(t('admin.preview.mobile')) ?></button>
    </div>
    <?= language_switcher() ?>
    <a class="btn" href="dashboard.php"><?= e(t('admin.preview.back_admin')) ?></a>
  </div>
</div>

<div class="preview-canvas" data-preview-canvas>
<header class="store-header">
  <div class="store-nav">
    <a class="store-brand" href="store_preview.php"><img src="../img/logo-fashionia.svg" alt="Fashionia"></a>
    <form class="store-search" action="store_preview.php" method="GET">
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="<?= e(t('admin.preview.search_placeholder')) ?>">
      <button type="submit"><?= e(t('common.search')) ?></button>
    </form>
  </div>
</header>

<main class="container">
  <nav class="category-tabs" aria-label="<?= e(t('catalog.category_nav_aria')) ?>">
    <a class="category-tab <?= $activeCategory === 0 ? 'active' : '' ?>" href="store_preview.php"><?= e(t('catalog.all_products')) ?></a>
    <?php foreach (($data['categories'] ?? []) as $cat): ?>
      <?php $cid = (int) $cat['category_id']; ?>
      <a class="category-tab <?= $activeCategory === $cid ? 'active' : '' ?>" href="store_preview.php?category=<?= $cid ?>">
        <?= e(category_label((string) $cat['category_name'])) ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php foreach (($data['sections'] ?? []) as $section): ?>
    <section class="category-section">
      <div class="category-section-head">
        <div>
          <p class="eyebrow"><?= e(t('catalog.category_eyebrow')) ?></p>
          <h2><?= e(category_label((string) $section['category_name'])) ?></h2>
        </div>
        <div class="category-section-meta">
          <span><?= e(t('catalog.product_count', [':count' => count($section['products'])])) ?></span>
          <?php if ($activeCategory === 0): ?>
            <a href="store_preview.php?category=<?= (int) $section['category_id'] ?>"><?= e(t('catalog.view_category')) ?> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </div>
      </div>
      <div class="product-grid">
        <?php foreach ($section['products'] as $product): ?>
          <article class="card product-card">
            <div class="product-media">
              <?php if (!empty($product['image'])): ?>
                <img src="../img/<?= e($product['image']) ?>" alt="<?= e($product['product_name']) ?>">
              <?php endif; ?>
            </div>
            <h3><?= e($product['product_name']) ?></h3>
            <?php if (!empty($product['has_discount'])): ?>
              <p class="price price-line">
                <span class="price-original"><?= format_rupiah($product['price']) ?></span>
                <span class="price-sale"><?= format_rupiah($product['sale_price']) ?></span>
              </p>
              <?php if (!empty($product['promotion_name'])): ?>
                <span class="badge badge-promo"><?= e($product['promotion_name']) ?></span>
              <?php endif; ?>
            <?php else: ?>
              <p class="price"><?= format_rupiah($product['price']) ?></p>
            <?php endif; ?>
            <p style="font-size:12px;color:var(--text-muted);margin-top:6px;"><?= e(t('admin.preview.stock')) ?> <?= (int) $product['stock'] ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</main>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>
