<?php
$pageTitle = t('catalog.title');
require APP_ROOT . '/views/layouts/store_header.php';
$activeCategory = (int) ($data['filters']['category'] ?? 0);
$search = (string) ($data['filters']['search'] ?? '');
$sections = $data['sections'] ?? [];
$searchSuffix = $search !== '' ? '&search=' . urlencode($search) : '';
?>

<section class="card store-hero">
  <div>
    <p class="eyebrow"><?= e(t('catalog.hero_eyebrow')) ?></p>
    <h1><?= e(t('catalog.hero_title')) ?></h1>
    <p><?= e(t('catalog.hero_subtitle')) ?></p>
    <a class="btn" href="#koleksi"><?= e(t('catalog.explore')) ?> <span aria-hidden="true">→</span></a>
  </div>
  <div class="store-hero-mark"><img src="img/logo-fashionia.svg" alt=""></div>
</section>

<nav class="category-tabs" aria-label="<?= e(t('catalog.category_nav_aria')) ?>">
  <a class="category-tab <?= $activeCategory === 0 ? 'active' : '' ?>"
     href="index.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"><?= e(t('catalog.all_products')) ?></a>
  <?php foreach (($data['categories'] ?? []) as $cat): ?>
    <?php $cid = (int) $cat['category_id']; ?>
    <a class="category-tab <?= $activeCategory === $cid ? 'active' : '' ?>"
       href="index.php?category=<?= $cid ?><?= $searchSuffix ?>">
      <?= e(category_label((string) $cat['category_name'])) ?>
    </a>
  <?php endforeach; ?>
</nav>

<?php if ($search !== ''): ?>
  <p class="search-summary"><?= e(t('catalog.search_summary')) ?> <strong>"<?= e($search) ?>"</strong> — <a href="index.php"><?= e(t('common.reset')) ?></a></p>
<?php endif; ?>

<?php if (empty($sections)): ?>
  <div class="card" style="text-align:center;padding:40px;">
    <p style="margin-bottom:14px;"><?= e(t('catalog.no_results')) ?></p>
    <a class="btn" href="index.php"><?= e(t('catalog.view_all')) ?></a>
  </div>
<?php else: ?>
  <div id="koleksi">
    <?php foreach ($sections as $section): ?>
      <section class="category-section" id="category-<?= (int) $section['category_id'] ?>">
        <div class="category-section-head">
          <div>
            <p class="eyebrow"><?= e(t('catalog.category_eyebrow')) ?></p>
            <h2><?= e(category_label((string) $section['category_name'])) ?></h2>
          </div>
          <div class="category-section-meta">
            <span><?= e(t('catalog.product_count', [':count' => count($section['products'])])) ?></span>
            <?php if ($activeCategory === 0): ?>
              <a href="index.php?category=<?= (int) $section['category_id'] ?>"><?= e(t('catalog.view_category')) ?> <span aria-hidden="true">→</span></a>
            <?php endif; ?>
          </div>
        </div>
        <div class="product-grid">
          <?php foreach ($section['products'] as $product): ?>
            <article class="card product-card">
              <a href="product_details.php?id=<?= (int) $product['product_id'] ?>">
                <div class="product-media">
                  <?php if (!empty($product['image'])): ?>
                    <img src="img/<?= e($product['image']) ?>" alt="<?= e($product['product_name']) ?>">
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
                <?php if ((int) $product['stock'] <= 0): ?>
                  <span class="badge badge-out"><?= e(t('catalog.out_of_stock')) ?></span>
                <?php elseif ((int) $product['stock'] <= 5): ?>
                  <span class="badge badge-low"><?= e(t('catalog.low_stock', [':count' => (int) $product['stock']])) ?></span>
                <?php endif; ?>
              </a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
