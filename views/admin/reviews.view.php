<?php
$pageTitle = t('admin.reviews.title');
$activeMenu = 'reviews';
$fitLabels = [
    'small' => t('reviews.fit_small'),
    'true' => t('reviews.fit_true'),
    'large' => t('reviews.fit_large'),
];
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.reviews.heading')) ?></h3>
  <?php if (empty($data['reviews'])): ?>
    <p class="field-note"><?= e(t('admin.reviews.empty')) ?></p>
  <?php else: ?>
    <div class="table-responsive">
      <table>
        <thead>
          <tr>
            <th><?= e(t('admin.products.col_product')) ?></th>
            <th><?= e(t('admin.reviews.col_customer')) ?></th>
            <th><?= e(t('admin.reviews.col_rating')) ?></th>
            <th><?= e(t('admin.reviews.col_fit')) ?></th>
            <th><?= e(t('admin.reviews.col_comment')) ?></th>
            <th><?= e(t('admin.products.col_action')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['reviews'] as $rev): ?>
            <tr>
              <td><?= e($rev['product_name']) ?></td>
              <td><?= e($rev['full_name']) ?><br><small class="field-note"><?= e($rev['email']) ?></small></td>
              <td><?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?> (<?= (int) $rev['rating'] ?>/5)</td>
              <td><span class="badge"><?= e($fitLabels[(string) $rev['fit_score']] ?? $fitLabels['true']) ?></span></td>
              <td><?= e($rev['comment']) ?></td>
              <td>
                <form method="POST" action="reviews.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="review_id" value="<?= (int) $rev['review_id'] ?>">
                  <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('admin.reviews.confirm_delete')) ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
