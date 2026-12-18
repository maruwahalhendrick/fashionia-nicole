<?php
$pageTitle = t('wishlist.title');
require APP_ROOT . '/views/layouts/store_header.php';
$products = $data['products'] ?? [];
$wishlistIds = $data['wishlist_ids'] ?? [];
?>
<section class="category-section" data-wishlist-page>
  <div class="category-section-head">
    <div>
      <p class="eyebrow"><?= e(t('wishlist.eyebrow')) ?></p>
      <h1><?= e(t('wishlist.title')) ?></h1>
    </div>
    <a class="btn btn-secondary" href="index.php"><?= e(t('catalog.back_catalog')) ?></a>
  </div>

  <?php if ($products === []): ?>
    <div class="card empty-state" data-wishlist-empty>
      <p><?= e(t('wishlist.empty')) ?></p>
      <a class="btn" href="index.php"><?= e(t('wishlist.browse_cta')) ?></a>
    </div>
  <?php else: ?>
    <div class="product-grid" data-wishlist-grid>
      <?php foreach ($products as $product): ?>
        <?php require APP_ROOT . '/views/store/_product_card.view.php'; ?>
      <?php endforeach; ?>
    </div>
    <div class="card empty-state" data-wishlist-empty hidden>
      <p><?= e(t('wishlist.empty')) ?></p>
      <a class="btn" href="index.php"><?= e(t('wishlist.browse_cta')) ?></a>
    </div>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
