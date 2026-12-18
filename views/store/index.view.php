<?php
$pageTitle = t('catalog.title');
require APP_ROOT . '/views/layouts/store_header.php';
$filters = $data['filters'] ?? [];
$activeCategory = (int) ($filters['category'] ?? 0);
$search = (string) ($filters['search'] ?? '');
$gender = (string) ($filters['gender'] ?? '');
$sort = (string) ($filters['sort'] ?? '');
$sizeFilter = (string) ($filters['size'] ?? '');
$colorFilter = (string) ($filters['color'] ?? '');
$minPrice = $filters['min_price'] ?? null;
$maxPrice = $filters['max_price'] ?? null;
$sections = $data['sections'] ?? [];
$products = $data['products'] ?? [];
$sizeOptions = $data['filter_options']['sizes'] ?? [];
$colorOptions = $data['filter_options']['colors'] ?? [];
$searchSuffix = $search !== '' ? '&search=' . urlencode($search) : '';

// Query params kept in filter/sort forms (drop empty values).
$queryParams = [];
foreach (['category' => $activeCategory > 0 ? $activeCategory : null, 'search' => $search !== '' ? $search : null,
          'gender' => $gender !== '' ? $gender : null, 'sort' => $sort !== '' ? $sort : null,
          'size' => $sizeFilter !== '' ? $sizeFilter : null, 'color' => $colorFilter !== '' ? $colorFilter : null,
          'min_price' => $minPrice !== null ? (int) $minPrice : null, 'max_price' => $maxPrice !== null ? (int) $maxPrice : null] as $key => $value) {
    if ($value !== null) {
        $queryParams[$key] = $value;
    }
}
$urlWith = static function (array $changes) use ($queryParams): string {
    $query = $queryParams;
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    return 'index.php' . ($query !== [] ? '?' . http_build_query($query) : '');
};

$isFiltered = $sort !== '' || $sizeFilter !== '' || $colorFilter !== '' || $minPrice !== null || $maxPrice !== null || $gender !== '' || $search !== '';
$activeFilterCount = ($sizeFilter !== '' ? 1 : 0) + ($colorFilter !== '' ? 1 : 0) + ($minPrice !== null || $maxPrice !== null ? 1 : 0);
$chips = [];
if ($sizeFilter !== '') {
    $chips[] = ['label' => t('catalog.filter_size') . ': ' . $sizeFilter, 'remove' => $urlWith(['size' => null])];
}
if ($colorFilter !== '') {
    $chips[] = ['label' => t('catalog.filter_color') . ': ' . $colorFilter, 'remove' => $urlWith(['color' => null])];
}
if ($minPrice !== null || $maxPrice !== null) {
    $priceLabel = format_rupiah($minPrice ?? 0) . ' – ' . ($maxPrice !== null ? format_rupiah($maxPrice) : '∞');
    $chips[] = ['label' => $priceLabel, 'remove' => $urlWith(['min_price' => null, 'max_price' => null])];
}
if ($gender !== '') {
    $remove = ['gender' => null];
    $genderOnlyCategory = $activeCategory > 0 && ($gender === 'women' || $gender === 'men');
    if ($genderOnlyCategory) {
        $remove['category'] = null;
    }
    $chips[] = ['label' => $gender === 'women' ? t('gender.women') : t('gender.men'), 'remove' => $urlWith($remove)];
}
$resetUrl = 'index.php';
$resetParams = [];
if ($activeCategory > 0 && $gender === '') {
    $resetParams[] = 'category=' . $activeCategory;
}
if ($search !== '') {
    $resetParams[] = 'search=' . urlencode($search);
}
if ($resetParams !== []) {
    $resetUrl .= '?' . implode('&', $resetParams);
}
$sortOptions = [
    '' => t('catalog.sort_default'),
    'newest' => t('catalog.sort_newest'),
    'price_asc' => t('catalog.sort_price_asc'),
    'price_desc' => t('catalog.sort_price_desc'),
    'best_seller' => t('catalog.sort_best_seller'),
];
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
     href="<?= e($urlWith(['category' => null, 'gender' => null])) ?>"><?= e(t('catalog.all_products')) ?></a>
  <?php foreach (($data['categories'] ?? []) as $cat): ?>
    <?php $cid = (int) $cat['category_id']; ?>
    <a class="category-tab <?= $activeCategory === $cid && $gender === '' ? 'active' : '' ?>"
       href="<?= e($urlWith(['category' => $cid, 'gender' => null])) ?>">
      <?= e(category_label((string) $cat['category_name'])) ?>
    </a>
  <?php endforeach; ?>
</nav>

<div class="catalog-toolbar">
  <div class="catalog-toolbar-info">
    <strong><?= e($isFiltered ? t('catalog.results_heading') : t('catalog.collection')) ?></strong>
    <span><?= e(t('catalog.product_count', [':count' => count($products)])) ?></span>
  </div>
  <div class="catalog-toolbar-actions">
    <form method="GET" action="index.php" class="catalog-sort-form">
      <?php foreach ($queryParams as $key => $value): ?>
        <?php if ($key !== 'sort'): ?>
          <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
        <?php endif; ?>
      <?php endforeach; ?>
      <label class="sr-only" for="sort"><?= e(t('catalog.sort_label')) ?></label>
      <select id="sort" name="sort" data-auto-submit aria-label="<?= e(t('catalog.sort_label')) ?>">
        <?php foreach ($sortOptions as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button type="submit" class="btn btn-secondary"><?= e(t('common.apply')) ?></button></noscript>
    </form>
    <button type="button" class="btn btn-secondary catalog-filter-toggle" data-filter-open aria-haspopup="dialog">
      <?= e(t('catalog.filter_button')) ?><?php if ($activeFilterCount > 0): ?> <span class="filter-count"><?= $activeFilterCount ?></span><?php endif; ?>
    </button>
  </div>
</div>

<?php if ($chips !== []): ?>
  <div class="catalog-chips" aria-label="<?= e(t('catalog.filter_active')) ?>">
    <?php foreach ($chips as $chip): ?>
      <a class="filter-chip" href="<?= e($chip['remove']) ?>"><?= e($chip['label']) ?> <span aria-hidden="true">×</span></a>
    <?php endforeach; ?>
    <a class="filter-chip filter-chip-reset" href="<?= e($resetUrl) ?>"><?= e(t('common.reset')) ?></a>
  </div>
<?php endif; ?>

<div class="filter-drawer" data-filter-drawer hidden>
  <div class="filter-drawer-overlay" data-filter-close></div>
  <aside class="filter-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="filter-drawer-title">
    <div class="filter-drawer-head">
      <h2 id="filter-drawer-title"><?= e(t('catalog.filter_title')) ?></h2>
      <button type="button" class="icon-btn" data-filter-close aria-label="<?= e(t('common.close_menu')) ?>">×</button>
    </div>
    <form method="GET" action="index.php" id="filter-form" class="catalog-filter-form">
      <?php foreach ($queryParams as $key => $value): ?>
        <?php if (!in_array($key, ['size', 'color', 'min_price', 'max_price'], true)): ?>
          <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if ($activeCategory > 0): ?>
        <input type="hidden" name="category" value="<?= $activeCategory ?>">
      <?php endif; ?>
      <?php if ($search !== ''): ?>
        <input type="hidden" name="search" value="<?= e($search) ?>">
      <?php endif; ?>
      <div class="catalog-filter-field">
        <label for="filter_size"><?= e(t('catalog.filter_size')) ?></label>
        <select id="filter_size" name="size">
          <option value=""><?= e(t('catalog.filter_all_sizes')) ?></option>
          <?php foreach ($sizeOptions as $sizeOption): ?>
            <option value="<?= e($sizeOption) ?>" <?= $sizeFilter === $sizeOption ? 'selected' : '' ?>><?= e($sizeOption) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="catalog-filter-field">
        <label for="filter_color"><?= e(t('catalog.filter_color')) ?></label>
        <select id="filter_color" name="color">
          <option value=""><?= e(t('catalog.filter_all_colors')) ?></option>
          <?php foreach ($colorOptions as $colorOption): ?>
            <option value="<?= e($colorOption) ?>" <?= $colorFilter === $colorOption ? 'selected' : '' ?>><?= e($colorOption) ?></option>
          <?php endforeach; ?>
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
        <a class="btn btn-secondary" href="<?= e($resetUrl) ?>"><?= e(t('common.reset')) ?></a>
      </div>
    </form>
  </aside>
</div>

<?php if ($search !== ''): ?>
  <p class="search-summary"><?= e(t('catalog.search_summary')) ?> <strong>"<?= e($search) ?>"</strong> — <a href="<?= e($urlWith(['search' => null])) ?>"><?= e(t('common.reset')) ?></a></p>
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
        <div class="product-grid">
          <?php foreach ($products as $product): ?>
            <?php require APP_ROOT . '/views/store/_product_card.view.php'; ?>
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
                <a href="<?= e($urlWith(['category' => (int) $section['category_id'], 'gender' => null])) ?>"><?= e(t('catalog.view_category')) ?> <span aria-hidden="true">→</span></a>
              <?php endif; ?>
            </div>
          </div>
          <div class="product-grid">
            <?php foreach ($section['products'] as $product): ?>
              <?php require APP_ROOT . '/views/store/_product_card.view.php'; ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
