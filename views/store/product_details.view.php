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
if ($product && !empty($product['image']) && $colorOptions !== []) {
    $baseImgName = (string) $product['image'];
    foreach ($colorOptions as $candColor) {
        if (!empty($colorImages[$candColor]) && in_array($baseImgName, $colorImages[$candColor], true)) {
            $firstColor = (string) $candColor;
            break;
        }
    }
}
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
        if ($galleryImages === []) {
            $galleryImages = ['placeholder-product.svg'];
        }
        $hasMultipleGallery = count($galleryImages) > 1;
      ?>
      <?php if ($galleryImages !== []): ?>
        <div class="product-gallery-stage">
          <img class="product-gallery-main" data-gallery-main data-lightbox-open src="<?= e(product_image_url($galleryImages[0], false)) ?>" alt="<?= e($product['product_name']) ?>" title="<?= e(t('catalog.zoom_hint')) ?>">
          <button type="button" class="product-gallery-nav product-gallery-prev" data-gallery-prev aria-label="<?= e(t('catalog.gallery_prev')) ?>"<?= $hasMultipleGallery ? '' : ' hidden' ?>>&#8249;</button>
          <button type="button" class="product-gallery-nav product-gallery-next" data-gallery-next aria-label="<?= e(t('catalog.gallery_next')) ?>"<?= $hasMultipleGallery ? '' : ' hidden' ?>>&#8250;</button>
        </div>
        <div class="product-gallery-thumbs" data-gallery-thumbs<?= $hasMultipleGallery ? '' : ' hidden' ?>>
          <?php foreach ($galleryImages as $index => $galleryImage): ?>
            <button type="button" class="product-gallery-thumb<?= $index === 0 ? ' active' : '' ?>" data-gallery-thumb="<?= e(product_image_url($galleryImage, false)) ?>" data-gallery-index="<?= (int) $index ?>" aria-label="<?= e($product['product_name']) ?> <?= (int) ($index + 1) ?>">
              <img src="<?= e(product_image_url($galleryImage, false)) ?>" alt="<?= e($product['product_name']) ?> <?= (int) ($index + 1) ?>">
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
                <?php if ($sizeChartType !== 'onesize'): ?><button type="button" class="link-btn" data-size-guide-open><?= e(t('catalog.size_guide')) ?></button><?php endif; ?>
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
                           <?= (string) $color === $firstColor ? 'checked' : '' ?> required>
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
      <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled><?= e(t('catalog.out_of_stock')) ?></button>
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
            <tr><td>36</td><td>23</td></tr>
            <tr><td>37</td><td>23,5</td></tr>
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

  <?php
    $reviewSummary = $data['review_summary'] ?? ['reviews' => [], 'count' => 0, 'avg_rating' => 0.0, 'fit' => ['small' => 0, 'true' => 0, 'large' => 0]];
    $canReview = !empty($data['can_review']);
    $fitLabels = [
        'small' => t('reviews.fit_small'),
        'true' => t('reviews.fit_true'),
        'large' => t('reviews.fit_large'),
    ];
  ?>
  <section id="reviews" class="card reviews-section">
    <div class="reviews-head">
      <div>
        <p class="eyebrow"><?= e(t('reviews.eyebrow')) ?></p>
        <h2><?= e(t('reviews.section_title')) ?> (<?= (int) $reviewSummary['count'] ?>)</h2>
      </div>
      <?php if ((int) $reviewSummary['count'] > 0 && $sizeChartType !== 'onesize'): ?>
        <div class="reviews-avg">
          <strong><?= number_format((float) $reviewSummary['avg_rating'], 1) ?> / 5.0</strong>
          <span class="review-stars"><?= str_repeat('★', (int) round((float) $reviewSummary['avg_rating'])) . str_repeat('☆', 5 - (int) round((float) $reviewSummary['avg_rating'])) ?></span>
        </div>
      <?php endif; ?>
    </div>

    <?php if ((int) $reviewSummary['count'] > 0): ?>
      <div class="fit-score-box" data-fit-score-box>
        <p class="fit-score-title"><?= e(t('reviews.fit_title')) ?></p>
        <div class="fit-score-bars">
          <?php foreach (['small', 'true', 'large'] as $fk): ?>
            <div class="fit-score-row">
              <span><?= e($fitLabels[$fk]) ?></span>
              <div class="fit-score-track"><div class="fit-score-fill" style="width:<?= (int) ($reviewSummary['fit'][$fk] ?? 0) ?>%"></div></div>
              <span><?= (int) ($reviewSummary['fit'][$fk] ?? 0) ?>%</span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canReview): ?>
      <form method="POST" action="submit_review.php" class="review-form">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
        <h3><?= e(t('reviews.form_title')) ?></h3>
        <div class="review-form-row">
          <div>
            <label for="review_rating"><?= e(t('reviews.rating_label')) ?></label>
            <select id="review_rating" name="rating" required>
              <option value="5">★★★★★ (5)</option>
              <option value="4">★★★★☆ (4)</option>
              <option value="3">★★★☆☆ (3)</option>
              <option value="2">★★☆☆☆ (2)</option>
              <option value="1">★☆☆☆☆ (1)</option>
            </select>
          </div>
          <?php if ($sizeChartType !== 'onesize'): ?>
          <div>
            <label for="review_fit"><?= e(t('reviews.fit_label')) ?></label>
            <select id="review_fit" name="fit_score" required>
              <option value="true"><?= e(t('reviews.fit_true')) ?></option>
              <option value="small"><?= e(t('reviews.fit_small')) ?></option>
              <option value="large"><?= e(t('reviews.fit_large')) ?></option>
            </select>
          </div>
          <?php else: ?>
            <input type="hidden" name="fit_score" value="true">
          <?php endif; ?>
        </div>
        <div>
          <label for="review_comment"><?= e(t('reviews.comment_label')) ?></label>
          <textarea id="review_comment" name="comment" rows="3" required placeholder="<?= e(t('reviews.comment_placeholder')) ?>"></textarea>
        </div>
        <button type="submit" class="btn"><?= e(t('reviews.submit_btn')) ?></button>
      </form>
    <?php else: ?>
      <p class="field-note" style="margin-bottom:14px;"><?= e(t('reviews.verified_buyer_note')) ?></p>
    <?php endif; ?>

    <?php if (empty($reviewSummary['reviews'])): ?>
      <p class="field-note"><?= e(t('reviews.empty_product')) ?></p>
    <?php else: ?>
      <div class="review-list">
        <?php foreach ($reviewSummary['reviews'] as $rev): ?>
          <article class="review-item">
            <div class="review-card-head">
              <div>
                <strong><?= e($rev['full_name']) ?></strong>
                <span class="review-stars"><?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?></span>
              </div>
              <?php if ($sizeChartType !== 'onesize'): ?><span class="badge"><?= e($fitLabels[(string) $rev['fit_score']] ?? $fitLabels['true']) ?></span><?php endif; ?>
            </div>
            <p class="review-comment"><?= e($rev['comment']) ?></p>
            <p class="field-note"><?= e((string) $rev['created_at']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <dialog class="lightbox-dialog" data-lightbox-dialog aria-label="<?= e($product['product_name']) ?>">
    <button type="button" class="lightbox-close" data-lightbox-close aria-label="<?= e(t('catalog.size_guide_close')) ?>">×</button>
    <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-prev aria-label="<?= e(t('catalog.gallery_prev')) ?>">&#8249;</button>
    <img class="lightbox-img" data-lightbox-img src="<?= e(product_image_url($galleryImages[0] ?? '', false)) ?>" alt="<?= e($product['product_name']) ?>">
    <button type="button" class="lightbox-nav lightbox-next" data-lightbox-next aria-label="<?= e(t('catalog.gallery_next')) ?>">&#8250;</button>
  </dialog>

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
