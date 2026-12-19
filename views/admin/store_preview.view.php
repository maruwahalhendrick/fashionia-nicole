<?php
$activeCategory = (int) ($data['filters']['category'] ?? 0);
$search = (string) ($data['filters']['search'] ?? '');
$isId = function_exists('current_lang') && current_lang() === 'id';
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
      <input id="preview-live-search" type="search" name="search" value="<?= e($search) ?>" placeholder="<?= e(t('admin.preview.search_placeholder')) ?>" autocomplete="off">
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
    <?php $secCatName = category_label((string) $section['category_name']); ?>
    <section class="category-section" data-preview-section>
      <div class="category-section-head">
        <div>
          <p class="eyebrow"><?= e(t('catalog.category_eyebrow')) ?></p>
          <h2><?= e($secCatName) ?></h2>
        </div>
        <div class="category-section-meta">
          <span data-section-count><?= e(t('catalog.product_count', [':count' => count($section['products'])])) ?></span>
          <?php if ($activeCategory === 0): ?>
            <a href="store_preview.php?category=<?= (int) $section['category_id'] ?>"><?= e(t('catalog.view_category')) ?> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </div>
      </div>
      <div class="product-grid">
        <?php foreach ($section['products'] as $product): ?>
          <?php
            $cardBlob = strtolower(trim(implode(' ', [
                (string) ($product['product_name'] ?? ''),
                $secCatName,
                (string) ($product['promotion_name'] ?? ''),
            ])));
          ?>
          <article class="card product-card" data-preview-card data-search="<?= e($cardBlob) ?>">
            <a href="../product_details.php?id=<?= (int) $product['product_id'] ?>" class="product-media-link" title="<?= e($product['product_name']) ?>">
              <div class="product-media">
                <img src="<?= e(product_image_url($product['image'] ?? '', true)) ?>" alt="<?= e($product['product_name']) ?>" loading="lazy">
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
            </a>
            <div class="product-meta" style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-top:6px;">
              <span><?= e(t('admin.preview.stock')) ?> <?= (int) $product['stock'] ?></span>
              <a href="products.php?edit=<?= (int) $product['product_id'] ?>" style="color:var(--brand-primary);font-weight:700;text-decoration:none;"><?= e(t('common.edit')) ?></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
  <div id="preview-live-empty" class="card" style="padding:28px;text-align:center;color:var(--text-muted);" hidden>
    <?= e($isId ? 'Tidak ada produk yang cocok dengan pencarian.' : 'No products match your search.') ?>
  </div>
</main>
</div>
<script src="../assets/js/app.js"></script>
<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var input = document.getElementById('preview-live-search');
  var emptyEl = document.getElementById('preview-live-empty');
  var sections = Array.prototype.slice.call(document.querySelectorAll('[data-preview-section]'));

  var filterPreview = function () {
    var q = input ? String(input.value || '').trim().toLowerCase() : '';
    var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
    var totalVisible = 0;

    sections.forEach(function (sec) {
      var cards = Array.prototype.slice.call(sec.querySelectorAll('[data-preview-card]'));
      var secVisible = 0;
      cards.forEach(function (card) {
        var blob = card.getAttribute('data-search') || '';
        var ok = tokens.every(function (tok) { return blob.indexOf(tok) !== -1; });
        card.hidden = !ok;
        if (ok) secVisible++;
      });
      sec.hidden = secVisible === 0;
      totalVisible += secVisible;
      var cnt = sec.querySelector('[data-section-count]');
      if (cnt) {
        cnt.textContent = secVisible + (isId ? ' produk' : (secVisible === 1 ? ' product' : ' products'));
      }
    });

    if (emptyEl) emptyEl.hidden = totalVisible > 0 || sections.length === 0;
  };

  if (input) input.addEventListener('input', filterPreview);
})();
</script>
</body>
</html>
