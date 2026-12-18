<?php
$pageTitle = t('reviews.page_title');
require APP_ROOT . '/views/layouts/store_header.php';
$myReviews = $data['my_reviews'] ?? [];
$toReview = $data['to_review'] ?? [];
$fitLabels = [
    'small' => t('reviews.fit_small'),
    'true' => t('reviews.fit_true'),
    'large' => t('reviews.fit_large'),
];
?>
<section class="category-section">
  <div class="category-section-head">
    <div>
      <p class="eyebrow"><?= e(t('reviews.eyebrow')) ?></p>
      <h1><?= e(t('reviews.page_title')) ?></h1>
    </div>
    <a class="btn btn-secondary" href="my_orders.php"><?= e(t('nav.my_orders')) ?></a>
  </div>

  <?php if ($toReview !== []): ?>
    <div class="card" style="margin-bottom:20px;">
      <h2 style="margin-bottom:12px;"><?= e(t('reviews.pending_title')) ?></h2>
      <div class="review-pending-list">
        <?php foreach ($toReview as $item): ?>
          <div class="review-pending-item">
            <div style="display:flex;align-items:center;gap:12px;">
              <?php if (!empty($item['image'])): ?>
                <img class="cart-thumb" src="img/<?= e($item['image']) ?>" alt="<?= e($item['product_name']) ?>">
              <?php endif; ?>
              <strong><?= e($item['product_name']) ?></strong>
            </div>
            <a class="btn btn-secondary" href="product_details.php?id=<?= (int) $item['product_id'] ?>#reviews"><?= e(t('reviews.write_cta')) ?></a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($myReviews === []): ?>
    <div class="card empty-state">
      <p><?= e(t('reviews.empty_mine')) ?></p>
      <a class="btn" href="index.php"><?= e(t('catalog.back_catalog')) ?></a>
    </div>
  <?php else: ?>
    <div class="review-list">
      <?php foreach ($myReviews as $rev): ?>
        <article class="card review-card">
          <div class="review-card-head">
            <a href="product_details.php?id=<?= (int) $rev['product_id'] ?>#reviews" class="review-product-link">
              <?php if (!empty($rev['image'])): ?>
                <img class="cart-thumb" src="img/<?= e($rev['image']) ?>" alt="<?= e($rev['product_name']) ?>">
              <?php endif; ?>
              <div>
                <strong><?= e($rev['product_name']) ?></strong>
                <div class="review-stars" aria-label="<?= (int) $rev['rating'] ?>/5"><?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?></div>
              </div>
            </a>
            <span class="badge"><?= e($fitLabels[(string) $rev['fit_score']] ?? $fitLabels['true']) ?></span>
          </div>
          <p class="review-comment"><?= e($rev['comment']) ?></p>
          <p class="field-note"><?= e((string) $rev['created_at']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
