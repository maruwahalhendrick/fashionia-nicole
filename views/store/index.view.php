<?php
$pageTitle = t('catalog.title');
require APP_ROOT . '/views/layouts/store_header.php';
$activeCategory = (int) ($data['filters']['category'] ?? 0);
$search = (string) ($data['filters']['search'] ?? '');
$sort = (string) ($data['filters']['sort'] ?? '');
$minPrice = $data['filters']['min_price'] ?? null;
$maxPrice = $data['filters']['max_price'] ?? null;
$sections = $data['sections'] ?? [];
$products = $data['products'] ?? [];
$searchSuffix = $search !== '' ? '&search=' . urlencode($search) : '';
$isFiltered = $sort !== '' || $minPrice !== null || $maxPrice !== null;
$resetParams = [];
if ($activeCategory > 0) {
    $resetParams[] = 'category=' . $activeCategory;
}
if ($search !== '') {
    $resetParams[] = 'search=' . urlencode($search);
}
$resetUrl = 'index.php' . ($resetParams !== [] ? '?' . implode('&', $resetParams) : '');

$renderProductCard = static function (array $product): void {
    ?>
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
        <?php if ((int) ($product['sold_count'] ?? 0) > 0): ?>
          <span class="badge badge-sold"><?= e(t('catalog.sold_count', [':count' => (int) $product['sold_count']])) ?></span>
        <?php endif; ?>
        <?php if ((int) $product['stock'] <= 0): ?>
          <span class="badge badge-out"><?= e(t('catalog.out_of_stock')) ?></span>
        <?php elseif ((int) $product['stock'] <= 5): ?>
          <span class="badge badge-low"><?= e(t('catalog.low_stock', [':count' => (int) $product['stock']])) ?></span>
        <?php endif; ?>
      </a>
    </article>
    <?php
};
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

<form class="catalog-filters card" method="GET" action="index.php">
  <?php if ($activeCategory > 0): ?>
    <input type="hidden" name="category" value="<?= $activeCategory ?>">
  <?php endif; ?>
  <?php if ($search !== ''): ?>
    <input type="hidden" name="search" value="<?= e($search) ?>">
  <?php endif; ?>
  <div class="catalog-filter-field">
    <label for="sort"><?= e(t('catalog.sort_label')) ?></label>
    <select id="sort" name="sort">
      <option value="" <?= $sort === '' ? 'selected' : '' ?>><?= e(t('catalog.sort_default')) ?></option>
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(t('catalog.sort_newest')) ?></option>
      <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>><?= e(t('catalog.sort_price_asc')) ?></option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>><?= e(t('catalog.sort_price_desc')) ?></option>
      <option value="best_seller" <?= $sort === 'best_seller' ? 'selected' : '' ?>><?= e(t('catalog.sort_best_seller')) ?></option>
    </select>
  </div>
  <div class="catalog-filter-field">
    <label for="min_price"><?= e(t('catalog.price_min')) ?></label>
    <input id="min_price" type="number" name="min_price" min="0" step="1000" value="<?= $minPrice !== null ? e((string) (int) $minPrice) : '' ?>" placeholder="0">
  </div>
  <div class="catalog-filter-field">
    <label for="max_price"><?= e(t('catalog.price_max')) ?></label>
    <input id="max_price" type="number" name="max_price" min="0" step="1000" value="<?= $maxPrice !== null ? e((string) (int) $maxPrice) : '' ?>" placeholder="1000000">
  </div>
  <div class="catalog-filter-actions">
    <button type="submit" class="btn"><?= e(t('common.apply')) ?></button>
    <?php if ($isFiltered): ?>
      <a class="btn btn-secondary" href="<?= e($resetUrl) ?>"><?= e(t('common.reset')) ?></a>
    <?php endif; ?>
  </div>
</form>

<?php if ($search !== ''): ?>
  <p class="search-summary"><?= e(t('catalog.search_summary')) ?> <strong>"<?= e($search) ?>"</strong> — <a href="index.php"><?= e(t('common.reset')) ?></a></p>
<?php endif; ?>

<?php if (empty($products)): ?>
  <div class="card" style="text-align:center;padding:40px;">
    <p style="margin-bottom:14px;"><?= e(t('catalog.no_results')) ?></p>
    <a class="btn" href="index.php"><?= e(t('catalog.view_all')) ?></a>
  </div>
<?php else: ?>
  <div id="koleksi">
    <?php if ($isFiltered): ?>
      <section class="category-section">
        <div class="category-section-head">
          <div>
            <p class="eyebrow"><?= e(t('catalog.category_eyebrow')) ?></p>
            <h2><?= e(t('catalog.results_heading')) ?></h2>
          </div>
          <div class="category-section-meta">
            <span><?= e(t('catalog.product_count', [':count' => count($products)])) ?></span>
          </div>
        </div>
        <div class="product-grid">
          <?php foreach ($products as $product): ?>
            <?php $renderProductCard($product); ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php else: ?>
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
              <?php $renderProductCard($product); ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
