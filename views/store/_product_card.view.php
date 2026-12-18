<?php
/** Shared product card. Expects $product (decorated with pricing, sold_count, colors). */
$isOut = (int) $product['stock'] <= 0;
$isOnSale = !empty($product['has_discount']);
$cardColors = $product['colors'] ?? [];
$cardUser = current_user();
$canWishlist = $cardUser !== null && ($cardUser['role'] ?? '') !== 'admin';
$cardWishlistIds = $wishlistIds ?? ($data['wishlist_ids'] ?? []);
$isWishlisted = $canWishlist && in_array((int) $product['product_id'], $cardWishlistIds, true);
?>
<article class="card product-card">
  <div class="product-media-wrap">
    <a href="product_details.php?id=<?= (int) $product['product_id'] ?>" class="product-media-link">
      <div class="product-media">
        <?php if (!empty($product['image'])): ?>
          <img src="img/<?= e($product['image']) ?>" alt="<?= e($product['product_name']) ?>" loading="lazy">
        <?php endif; ?>
        <?php if ($isOut): ?>
          <span class="product-flag badge-out"><?= e(t('catalog.out_of_stock')) ?></span>
        <?php elseif ($isOnSale): ?>
          <span class="product-flag badge-sale"><?= e(t('catalog.sale_badge')) ?></span>
        <?php endif; ?>
      </div>
    </a>
    <?php if ($canWishlist): ?>
      <button type="button" class="wishlist-btn<?= $isWishlisted ? ' active' : '' ?>" data-wishlist-toggle="<?= (int) $product['product_id'] ?>"
              data-label-add="<?= e(t('catalog.wishlist_add')) ?>" data-label-remove="<?= e(t('catalog.wishlist_remove')) ?>"
              aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>" aria-label="<?= e($isWishlisted ? t('catalog.wishlist_remove') : t('catalog.wishlist_add')) ?>"
              title="<?= e($isWishlisted ? t('catalog.wishlist_remove') : t('catalog.wishlist_add')) ?>">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 20.5s-7.2-4.4-9.3-8.5C.8 8.6 2.7 5 6.2 5c2.1 0 3.7 1.1 4.6 2.6h2.4C14.1 6.1 15.7 5 17.8 5c3.5 0 5.4 3.6 3.5 7-2.1 4.1-9.3 8.5-9.3 8.5z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
      </button>
    <?php endif; ?>
  </div>
  <a href="product_details.php?id=<?= (int) $product['product_id'] ?>" class="product-card-body">
    <h3><?= e($product['product_name']) ?></h3>
    <?php if ($isOnSale): ?>
      <p class="price price-line">
        <span class="price-original"><?= format_rupiah($product['price']) ?></span>
        <span class="price-sale"><?= format_rupiah($product['sale_price']) ?></span>
      </p>
    <?php else: ?>
      <p class="price"><?= format_rupiah($product['price']) ?></p>
    <?php endif; ?>
    <?php if ($cardColors !== []): ?>
      <span class="product-swatches" aria-hidden="true">
        <?php foreach (array_slice($cardColors, 0, 5) as $swatchColor): ?>
          <span class="product-swatch" style="background:<?= e(color_swatch_hex((string) $swatchColor)) ?>" title="<?= e((string) $swatchColor) ?>"></span>
        <?php endforeach; ?>
        <?php if (count($cardColors) > 5): ?><span class="product-swatch-more">+<?= count($cardColors) - 5 ?></span><?php endif; ?>
      </span>
    <?php endif; ?>
    <span class="product-meta">
      <?php if ((int) ($product['sold_count'] ?? 0) > 0): ?>
        <?= e(t('catalog.sold_count', [':count' => (int) $product['sold_count']])) ?>
      <?php endif; ?>
      <?php if (!$isOut && (int) $product['stock'] <= 5): ?>
        <?= (int) ($product['sold_count'] ?? 0) > 0 ? ' · ' : '' ?><?= e(t('catalog.low_stock', [':count' => (int) $product['stock']])) ?>
      <?php endif; ?>
    </span>
  </a>
</article>
