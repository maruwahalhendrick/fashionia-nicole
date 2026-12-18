<?php
$product = $data['product'] ?? null;
$pageTitle = $product ? $product['product_name'] : t('catalog.product_not_found');
require APP_ROOT . '/views/layouts/store_header.php';
$user = current_user();
$sizeDeals = $data['size_deals'] ?? [];
$colorOptions = $data['color_options'] ?? [];
$sizePrices = $data['size_prices'] ?? [];
$firstSize = $sizePrices !== [] ? (string) array_key_first($sizePrices) : '';
$initialDeal = $sizeDeals[$firstSize] ?? ($sizeDeals[''] ?? ['original' => 0, 'final' => 0, 'promotion_name' => '']);
$hasDiscount = $initialDeal['final'] < $initialDeal['original'];
?>

<?php if (!$product): ?>
  <div class="card">
    <h2><?= e(t('catalog.product_not_found')) ?></h2>
    <p style="margin:12px 0;"><a class="btn" href="index.php"><?= e(t('catalog.back_catalog')) ?></a></p>
  </div>
<?php else: ?>
  <div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;">
    <div class="product-gallery">
      <?php $galleryImages = $data['gallery_images'] ?? (!empty($product['image']) ? [$product['image']] : []); ?>
      <?php if ($galleryImages !== []): ?>
        <div class="product-gallery-stage">
          <img class="product-gallery-main" data-gallery-main src="img/<?= e($galleryImages[0]) ?>" alt="<?= e($product['product_name']) ?>">
          <?php if (count($galleryImages) > 1): ?>
            <button type="button" class="product-gallery-nav product-gallery-prev" data-gallery-prev aria-label="<?= e(t('catalog.gallery_prev')) ?>">&#8249;</button>
            <button type="button" class="product-gallery-nav product-gallery-next" data-gallery-next aria-label="<?= e(t('catalog.gallery_next')) ?>">&#8250;</button>
          <?php endif; ?>
        </div>
        <?php if (count($galleryImages) > 1): ?>
          <div class="product-gallery-thumbs">
            <?php foreach ($galleryImages as $index => $galleryImage): ?>
              <button type="button" class="product-gallery-thumb<?= $index === 0 ? ' active' : '' ?>" data-gallery-thumb="img/<?= e($galleryImage) ?>" data-gallery-index="<?= (int) $index ?>" aria-label="<?= e($product['product_name']) ?> <?= (int) ($index + 1) ?>">
                <img src="img/<?= e($galleryImage) ?>" alt="<?= e($product['product_name']) ?> <?= (int) ($index + 1) ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div>
      <p style="color:var(--text-muted);font-size:13px;"><?= e($product['category_name'] ? category_label((string) $product['category_name']) : '') ?></p>
      <h1 style="margin:6px 0;"><?= e($product['product_name']) ?></h1>

      <div class="product-price-box">
        <p class="price price-line" style="font-size:22px;margin:10px 0;" data-price-box>
          <span class="price-original" data-price-original <?= $hasDiscount ? '' : 'hidden' ?>><?= format_rupiah($initialDeal['original']) ?></span>
          <span class="price-sale" data-price-final><?= format_rupiah($initialDeal['final']) ?></span>
        </p>
        <span class="badge badge-promo" data-promo-badge <?= $initialDeal['promotion_name'] !== '' ? '' : 'hidden' ?>><?= e($initialDeal['promotion_name']) ?></span>
      </div>

      <p style="margin-bottom:14px;"><?= e($product['description'] ?? '') ?></p>
      <p style="margin-bottom:16px;"><?= e(t('catalog.stock_available')) ?> <strong><?= (int) $product['stock'] ?></strong></p>

      <?php if ((int) $product['stock'] > 0): ?>
        <form action="add_to_cart.php" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">

          <?php if ($sizePrices !== []): ?>
            <fieldset class="variant-group">
              <legend><?= e(t('catalog.choose_size')) ?></legend>
              <div class="variant-options">
                <?php foreach ($sizeDeals as $size => $deal): ?>
                  <label class="variant-pill">
                    <input type="radio" name="selected_size" value="<?= e((string) $size) ?>"
                           data-original="<?= e((string) $deal['original']) ?>"
                           data-final="<?= e((string) $deal['final']) ?>"
                           data-promo="<?= e($deal['promotion_name']) ?>"
                           <?= (string) $size === $firstSize ? 'checked' : '' ?> required>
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
                  <label class="variant-pill">
                    <input type="radio" name="selected_color" value="<?= e($color) ?>" <?= $index === 0 ? 'checked' : '' ?> required>
                    <span><?= e($color) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          <?php endif; ?>

          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px;">
            <input type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>" required style="width:90px;padding:10px;border:1px solid var(--border);border-radius:6px;" aria-label="<?= e(t('cart.quantity')) ?>">
            <button type="submit" class="btn"><?= e(t('catalog.add_to_cart')) ?></button>
          </div>
        </form>
        <?php if (!$user): ?>
          <p class="field-note" style="margin-top:10px;"><?= e(t('catalog.guest_cart_note')) ?></p>
        <?php endif; ?>
      <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled><?= e(t('catalog.out_of_stock')) ?></button>
      <?php endif; ?>

      <p style="margin-top:20px;"><a href="index.php">&larr; <?= e(t('catalog.back_shopping')) ?></a></p>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
