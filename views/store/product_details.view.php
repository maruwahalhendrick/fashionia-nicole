<?php
$product = $data['product'] ?? null;
$pageTitle = $product ? $product['product_name'] : t('catalog.product_not_found');
require APP_ROOT . '/views/layouts/store_header.php';
$user = current_user();
$sizeDeals = $data['size_deals'] ?? [];
$colorOptions = $data['color_options'] ?? [];
$colorImages = $data['color_images'] ?? [];
$canWishlist = $user !== null && ($user['role'] ?? '') !== 'admin';
$wishlistIds = $data['wishlist_ids'] ?? [];
$isProductWishlisted = $canWishlist && $product && in_array((int) $product['product_id'], $wishlistIds, true);
$sizePrices = $data['size_prices'] ?? [];
$similarProducts = $data['similar_products'] ?? [];
$hasVariants = $sizePrices !== [];
$variantStocks = [];
foreach ($sizeDeals as $sizeKey => $sizeDealRow) {
    if ((string) $sizeKey !== '') {
        $variantStocks[(string) $sizeKey] = (int) ($sizeDealRow['stock'] ?? 0);
    }
}
$firstSize = '';
if ($hasVariants) {
    foreach ($variantStocks as $sizeKey => $sizeStock) {
        if ($sizeStock > 0) {
            $firstSize = (string) $sizeKey;
            break;
        }
    }
    if ($firstSize === '') {
        $firstSize = (string) array_key_first($sizeDeals);
    }
}
$initialDeal = $sizeDeals[$firstSize] ?? ($sizeDeals[''] ?? ['original' => 0, 'final' => 0, 'promotion_name' => '', 'stock' => 0]);
$hasDiscount = $initialDeal['final'] < $initialDeal['original'];
$firstColor = $colorOptions !== [] ? (string) $colorOptions[0] : '';
$selectedStock = $hasVariants ? (int) ($variantStocks[$firstSize] ?? 0) : ($product ? (int) $product['stock'] : 0);
$totalStock = $hasVariants ? array_sum($variantStocks) : $selectedStock;
$inStock = $totalStock > 0;
$categoryKey = strtolower(trim((string) ($product['category_name'] ?? '')));
$sizeChartType = in_array($categoryKey, ['bags', 'accessories'], true)
    ? 'onesize'
    : ($categoryKey === 'shoes' ? 'shoes' : 'apparel');
$shareMessage = $product ? t('catalog.share_query', [
    ':name' => (string) $product['product_name'],
    ':url' => 'product_details.php?id=' . (int) $product['product_id'],
    ':size' => $firstSize !== '' ? $firstSize : '-',
    ':color' => $firstColor !== '' ? $firstColor : '-',
]) : '';
?>

<?php if (!$product): ?>
  <div class="card">
    <h2><?= e(t('catalog.product_not_found')) ?></h2>
    <p style="margin:12px 0;"><a class="btn" href="index.php"><?= e(t('catalog.back_catalog')) ?></a></p>
  </div>
<?php else: ?>
  <div class="card product-layout">
    <div class="product-gallery" data-gallery-alt="<?= e($product['product_name']) ?>">
      <?php
        $fallbackGallery = $data['gallery_images'] ?? (!empty($product['image']) ? [$product['image']] : []);
        $galleryImages = ($firstColor !== '' && !empty($colorImages[$firstColor]))
            ? $colorImages[$firstColor]
            : $fallbackGallery;
        $hasMultipleGallery = count($galleryImages) > 1;
      ?>
      <?php if ($galleryImages !== []): ?>
        <div class="product-gallery-stage">
          <img class="product-gallery-main" data-gallery-main src="img/<?= e($galleryImages[0]) ?>" alt="<?= e($product['product_name']) ?>">
          <button type="button" class="product-gallery-nav product-gallery-prev" data-gallery-prev aria-label="<?= e(t('catalog.gallery_prev')) ?>"<?= $hasMultipleGallery ? '' : ' hidden' ?>>&#8249;</button>
          <button type="button" class="product-gallery-nav product-gallery-next" data-gallery-next aria-label="<?= e(t('catalog.gallery_next')) ?>"<?= $hasMultipleGallery ? '' : ' hidden' ?>>&#8250;</button>
        </div>
        <div class="product-gallery-thumbs" data-gallery-thumbs<?= $hasMultipleGallery ? '' : ' hidden' ?>>
          <?php foreach ($galleryImages as $index => $galleryImage): ?>
            <button type="button" class="product-gallery-thumb<?= $index === 0 ? ' active' : '' ?>" data-gallery-thumb="img/<?= e($galleryImage) ?>" data-gallery-index="<?= (int) $index ?>" aria-label="<?= e($product['product_name']) ?> <?= (int) ($index + 1) ?>">
              <img src="img/<?= e($galleryImage) ?>" alt="<?= e($product['product_name']) ?> <?= (int) ($index + 1) ?>">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="product-info">
      <p class="product-category"><?= e($product['category_name'] ? category_label((string) $product['category_name']) : '') ?></p>
      <h1 class="product-title"><?= e($product['product_name']) ?></h1>

      <div class="product-price-box">
        <p class="price price-line" style="font-size:22px;margin:10px 0;" data-price-box>
          <span class="price-original" data-price-original <?= $hasDiscount ? '' : 'hidden' ?>><?= format_rupiah($initialDeal['original']) ?></span>
          <span class="price-sale" data-price-final><?= format_rupiah($initialDeal['final']) ?></span>
        </p>
        <span class="badge badge-promo" data-promo-badge <?= $initialDeal['promotion_name'] !== '' ? '' : 'hidden' ?>><?= e($initialDeal['promotion_name']) ?></span>
      </div>

      <p class="product-description"><?= e($product['description'] ?? '') ?></p>
      <p class="product-stock" data-stock-display
         data-label-available="<?= e(t('catalog.stock_available')) ?>"
         data-label-low="<?= e(t('catalog.low_stock_left', [':count' => '{count}'])) ?>"
         data-label-out="<?= e(t('catalog.out_of_stock')) ?>">
        <?php if (!$inStock || $selectedStock <= 0): ?>
          <span class="badge badge-out"><?= e(t('catalog.out_of_stock')) ?></span>
        <?php elseif ($selectedStock <= 5): ?>
          <strong class="low-stock-label"><?= e(t('catalog.low_stock_left', [':count' => $selectedStock])) ?></strong>
        <?php else: ?>
          <?= e(t('catalog.stock_available')) ?> <strong><?= $selectedStock ?></strong>
        <?php endif; ?>
      </p>

      <?php if ($inStock): ?>
        <form id="add_to_cart_form" action="add_to_cart.php" method="POST"
              data-wa-number="<?= e(preg_replace('/\D+/', '', whatsapp_number()) ?? '') ?>"
              data-wa-name="<?= e((string) $product['product_name']) ?>"
              data-wa-url="product_details.php?id=<?= (int) $product['product_id'] ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">

          <?php if ($sizePrices !== []): ?>
            <fieldset class="variant-group">
              <div class="variant-legend-row">
                <legend><?= e(t('catalog.choose_size')) ?></legend>
                <button type="button" class="link-btn" data-size-guide-open><?= e(t('catalog.size_guide')) ?></button>
              </div>
              <div class="variant-options">
                <?php foreach ($sizeDeals as $size => $deal): ?>
                  <?php $dealStock = (int) ($deal['stock'] ?? 0); ?>
                  <label class="variant-pill<?= $dealStock <= 0 ? ' is-out-of-stock' : '' ?>">
                    <input type="radio" name="selected_size" value="<?= e((string) $size) ?>"
                           data-original="<?= e((string) $deal['original']) ?>"
                           data-final="<?= e((string) $deal['final']) ?>"
                           data-stock="<?= $dealStock ?>"
                           data-promo="<?= e($deal['promotion_name']) ?>"
                           <?= (string) $size === $firstSize && $dealStock > 0 ? 'checked' : '' ?>
                           <?= $dealStock <= 0 ? 'disabled' : '' ?> required>
                    <span><?= e((string) $size) ?> · <?= format_rupiah($deal['final']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          <?php endif; ?>

          <?php if ($colorOptions !== []): ?>
            <fieldset class="variant-group">
              <legend><?= e(t('catalog.choose_color')) ?></legend>
              <div class="variant-options">
                <?php foreach ($colorOptions as $index => $color): ?>
                  <?php
                    $mappedImgs = !empty($colorImages[$color]) ? $colorImages[$color] : $fallbackGallery;
                    $mappedPaths = array_map(static fn (string $img): string => 'img/' . $img, $mappedImgs);
                  ?>
                  <label class="variant-pill">
                    <input type="radio" name="selected_color" value="<?= e($color) ?>"
                           data-color-images="<?= e((string) json_encode($mappedPaths, JSON_UNESCAPED_SLASHES)) ?>"
                           <?= $index === 0 ? 'checked' : '' ?> required>
                    <span class="swatch-dot" style="background:<?= e(color_swatch_hex((string) $color)) ?>"></span>
                    <span><?= e($color) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          <?php endif; ?>

          <div class="product-buy-row">
            <input type="number" name="quantity" value="1" min="1" max="<?= $selectedStock ?>" required
                   class="qty-input" aria-label="<?= e(t('cart.quantity')) ?>">
            <button type="submit" class="btn add-to-cart-btn"><?= e(t('catalog.add_to_cart')) ?></button>
          </div>
        </form>
        <?php if (!$user): ?>
          <p class="field-note" style="margin-top:10px;"><?= e(t('catalog.guest_cart_note')) ?></p>
        <?php endif; ?>
        <div class="pdp-actions">
          <?php if ($canWishlist): ?>
            <button type="button" class="btn btn-secondary<?= $isProductWishlisted ? ' active' : '' ?>" data-wishlist-toggle="<?= (int) $product['product_id'] ?>"
                    data-label-add="<?= e(t('catalog.wishlist_add')) ?>" data-label-remove="<?= e(t('catalog.wishlist_remove')) ?>"
                    aria-pressed="<?= $isProductWishlisted ? 'true' : 'false' ?>">
              <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M12 20.5s-7.2-4.4-9.3-8.5C.8 8.6 2.7 5 6.2 5c2.1 0 3.7 1.1 4.6 2.6h2.4C14.1 6.1 15.7 5 17.8 5c3.5 0 5.4 3.6 3.5 7-2.1 4.1-9.3 8.5-9.3 8.5z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
              <span data-wishlist-label><?= e($isProductWishlisted ? t('catalog.wishlist_remove') : t('catalog.wishlist_add')) ?></span>
            </button>
          <?php endif; ?>
          <a class="btn btn-secondary btn-wa" data-wa-link href="<?= e(whatsapp_url($shareMessage)) ?>" target="_blank" rel="noopener"><?= e(t('catalog.share_whatsapp')) ?></a>
          <button type="button" class="btn btn-secondary" data-copy-link data-copied-label="<?= e(t('catalog.link_copied')) ?>"><?= e(t('catalog.copy_link')) ?></button>
        </div>
      <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled><?= e(t('catalog.out_of_stock')) ?></button>
      <?php endif; ?>

      <p class="product-back"><a href="index.php">&larr; <?= e(t('catalog.back_shopping')) ?></a></p>
    </div>
  </div>

  <?php if ($sizePrices !== []): ?>
    <dialog class="size-guide-dialog" data-size-guide-dialog aria-labelledby="size-guide-title">
      <div class="size-guide-head">
        <h2 id="size-guide-title"><?= e(t('catalog.size_guide_title')) ?></h2>
        <button type="button" class="icon-btn" data-size-guide-close aria-label="<?= e(t('catalog.size_guide_close')) ?>">×</button>
      </div>
      <?php if ($sizeChartType === 'shoes'): ?>
        <table class="size-guide-table">
          <thead><tr><th><?= e(t('catalog.size_guide_size')) ?></th><th><?= e(t('catalog.size_guide_foot')) ?></th></tr></thead>
          <tbody>
            <tr><td>38</td><td>24</td></tr>
            <tr><td>39</td><td>24,5</td></tr>
            <tr><td>40</td><td>25</td></tr>
            <tr><td>41</td><td>25,5</td></tr>
            <tr><td>42</td><td>26</td></tr>
          </tbody>
        </table>
        <p class="field-note"><?= e(t('catalog.size_guide_shoes_note')) ?></p>
      <?php elseif ($sizeChartType === 'onesize'): ?>
        <p><?= e(t('catalog.size_guide_onesize_note')) ?></p>
      <?php else: ?>
        <table class="size-guide-table">
          <thead><tr><th><?= e(t('catalog.size_guide_size')) ?></th><th><?= e(t('catalog.size_guide_chest')) ?></th><th><?= e(t('catalog.size_guide_length')) ?></th></tr></thead>
          <tbody>
            <tr><td>S</td><td>84–88</td><td>64</td></tr>
            <tr><td>M</td><td>88–92</td><td>66</td></tr>
            <tr><td>L</td><td>92–96</td><td>68</td></tr>
            <tr><td>XL</td><td>96–100</td><td>70</td></tr>
          </tbody>
        </table>
        <p class="field-note"><?= e(t('catalog.size_guide_apparel_note')) ?></p>
      <?php endif; ?>
    </dialog>
  <?php endif; ?>

  <?php if ($similarProducts !== []): ?>
    <section class="similar-section">
      <div class="category-section-head">
        <div>
          <p class="eyebrow"><?= e(t('catalog.similar_eyebrow')) ?></p>
          <h2><?= e(t('catalog.similar_title')) ?></h2>
        </div>
      </div>
      <div class="product-grid">
        <?php foreach ($similarProducts as $similar): ?>
          <?php $product = $similar; require APP_ROOT . '/views/store/_product_card.view.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($inStock): ?>
    <div class="pdp-sticky-bar">
      <button type="submit" form="add_to_cart_form" class="btn"><?= e(t('catalog.add_to_cart')) ?></button>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
