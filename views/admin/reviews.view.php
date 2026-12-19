<?php
$pageTitle = t('admin.reviews.title');
$activeMenu = 'reviews';
$reviews = $data['reviews'] ?? [];
$isId = function_exists('current_lang') && current_lang() === 'id';
$fitLabels = [
    'small' => t('reviews.fit_small'),
    'true' => t('reviews.fit_true'),
    'large' => t('reviews.fit_large'),
];
ob_start();
?>
<div class="card">
  <div class="list-toolbar">
    <div>
      <h3 style="margin:0;"><?= e(t('admin.reviews.heading')) ?></h3>
      <span class="record-count" id="reviews-live-count"><?= count($reviews) ?> <?= e($isId ? 'ulasan' : 'reviews') ?></span>
    </div>
    <?php if (!empty($reviews)): ?>
      <div class="list-filter-form">
        <div class="live-search-wrap">
          <input id="reviews-live-search" type="search"
                 placeholder="<?= e($isId ? 'Cari produk, nama user, email, atau komentar...' : 'Search product, customer, email, or comment...') ?>"
                 autocomplete="off">
          <button type="button" class="live-search-clear" id="reviews-search-clear" aria-label="<?= e($isId ? 'Bersihkan pencarian' : 'Clear search') ?>" hidden>&times;</button>
        </div>
        <select id="reviews-rating-filter" aria-label="<?= e(t('admin.reviews.col_rating')) ?>">
          <option value=""><?= e($isId ? 'Semua Rating' : 'All Ratings') ?></option>
          <option value="5">5 ★</option>
          <option value="4">4 ★</option>
          <option value="3">3 ★</option>
          <option value="2">2 ★</option>
          <option value="1">1 ★</option>
        </select>
      </div>
    <?php endif; ?>
  </div>
  <?php if (empty($reviews)): ?>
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
          <?php foreach ($reviews as $rev): ?>
            <?php
              $fitText = (string) ($fitLabels[(string) $rev['fit_score']] ?? $fitLabels['true']);
              $rSearch = strtolower(trim(implode(' ', [
                  (string) ($rev['product_name'] ?? ''),
                  (string) ($rev['full_name'] ?? ''),
                  (string) ($rev['email'] ?? ''),
                  (string) ($rev['comment'] ?? ''),
                  $fitText,
              ])));
            ?>
            <tr data-review-row data-search="<?= e($rSearch) ?>" data-rating="<?= (int) $rev['rating'] ?>">
              <td><strong><?= e($rev['product_name']) ?></strong></td>
              <td><?= e($rev['full_name']) ?><br><small class="field-note"><?= e($rev['email']) ?></small></td>
              <td><?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?> (<?= (int) $rev['rating'] ?>/5)</td>
              <td><span class="badge"><?= e($fitText) ?></span></td>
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
          <tr id="reviews-live-empty" class="live-empty-row" hidden>
            <td colspan="6"><?= e($isId ? 'Tidak ada ulasan yang cocok dengan pencarian.' : 'No reviews match your search.') ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var searchInput = document.getElementById('reviews-live-search');
  var clearBtn = document.getElementById('reviews-search-clear');
  var ratingSelect = document.getElementById('reviews-rating-filter');
  var countEl = document.getElementById('reviews-live-count');
  var emptyRow = document.getElementById('reviews-live-empty');
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-review-row]'));

  var filterRows = function () {
    var q = searchInput ? String(searchInput.value || '').trim().toLowerCase() : '';
    var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
    var rating = ratingSelect ? String(ratingSelect.value || '') : '';
    if (clearBtn) clearBtn.hidden = q === '';
    var visible = 0;
    rows.forEach(function (row) {
      var blob = row.getAttribute('data-search') || '';
      var rRat = row.getAttribute('data-rating') || '';
      var ok = tokens.every(function (tok) { return blob.indexOf(tok) !== -1; }) && (!rating || rRat === rating);
      row.hidden = !ok;
      if (ok) visible++;
    });
    if (emptyRow) emptyRow.hidden = visible > 0 || rows.length === 0;
    if (countEl && rows.length > 0) {
      countEl.textContent = (tokens.length > 0 || rating)
        ? (isId ? 'Menampilkan ' + visible + ' dari ' + rows.length + ' ulasan' : 'Showing ' + visible + ' of ' + rows.length + ' reviews')
        : (rows.length + (isId ? ' ulasan' : ' reviews'));
    }
  };

  if (searchInput) searchInput.addEventListener('input', filterRows);
  if (ratingSelect) ratingSelect.addEventListener('change', filterRows);
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      if (searchInput) { searchInput.value = ''; searchInput.focus(); }
      filterRows();
    });
  }
  filterRows();
})();
</script>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
