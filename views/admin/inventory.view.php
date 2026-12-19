<?php
$pageTitle = t('admin.nav.inventory');
$activeMenu = 'inventory';
$searchAction = 'inventory.php';
$searchPlaceholder = t('admin.products.name') . '...';
$summary = $data['summary'] ?? [];
$currentFilter = (string) ($data['filters']['filter'] ?? 'all');
$searchVal = (string) ($data['filters']['search'] ?? '');
$products = $data['products'] ?? [];
$isId = function_exists('current_lang') && current_lang() === 'id';
ob_start();
?>
<div class="kpi-grid">
  <div class="card"><p><?= e(t('admin.inventory.total_sku')) ?></p><h2><?= (int) ($summary['total_sku'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.inventory.low')) ?></p><h2><?= (int) ($summary['low_stock'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.inventory.out')) ?></p><h2><?= (int) ($summary['out_of_stock'] ?? 0) ?></h2></div>
</div>

<div class="card">
  <div class="list-toolbar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <a class="btn <?= $currentFilter === 'all' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=all"><?= e(t('common.all')) ?> (<?= (int) ($summary['total_sku'] ?? 0) ?>)</a>
      <a class="btn <?= $currentFilter === 'low' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=low"><?= e(t('admin.inventory.filter_low')) ?> (<?= (int) ($summary['low_stock'] ?? 0) ?>)</a>
      <a class="btn <?= $currentFilter === 'out' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=out"><?= e(t('admin.inventory.filter_out')) ?> (<?= (int) ($summary['out_of_stock'] ?? 0) ?>)</a>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <div class="live-search-wrap">
        <input id="inventory-live-search" type="search" value="<?= e($searchVal) ?>"
               placeholder="<?= e($isId ? 'Cari nama produk, kategori, atau ukuran...' : 'Search product, category, or size...') ?>"
               autocomplete="off" style="min-width:230px;">
        <button type="button" class="live-search-clear" id="inventory-search-clear" aria-label="<?= e($isId ? 'Bersihkan pencarian' : 'Clear search') ?>" hidden>&times;</button>
      </div>
      <span class="record-count" id="inventory-live-count"><?= count($products) ?> <?= e($isId ? 'produk' : 'products') ?></span>
    </div>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <h3><?= e($isId ? 'Tidak ada produk pada filter ini' : 'No products in this filter') ?></h3>
      <p><?= e($currentFilter === 'out'
        ? ($isId ? 'Semua produk saat ini masih memiliki stok tersedia.' : 'All products currently have stock available.')
        : ($isId ? 'Coba ubah filter atau kata kunci pencarian.' : 'Try switching filters or clearing your search.')) ?></p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table>
        <thead>
          <tr>
            <th><?= e(t('admin.inventory.col_product')) ?></th>
            <th><?= e(t('admin.inventory.col_category')) ?></th>
            <th><?= e(t('admin.inventory.col_current_stock')) ?></th>
            <th><?= e($isId ? 'Rincian Varian' : 'Variant Breakdown') ?></th>
            <th><?= e(t('admin.inventory.col_update_stock')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $prod): ?>
            <?php
              $stockNum = (int) $prod['stock'];
              $badgeClass = $stockNum <= 0 ? 'badge-out' : ($stockNum <= 5 ? 'badge-low' : 'badge-ok');
              $variants = is_array($prod['variant_list'] ?? null) ? $prod['variant_list'] : [];
              $sizeTokens = array_map(static fn (array $v): string => (string) $v['size'], $variants);
              $catLabel = $prod['category_name'] ? category_label((string) $prod['category_name']) : '-';
              $searchBlob = strtolower(trim(implode(' ', [
                  (string) $prod['product_name'],
                  $catLabel,
                  implode(' ', $sizeTokens),
              ])));
            ?>
            <tr data-inv-row data-search="<?= e($searchBlob) ?>">
              <td><strong><?= e($prod['product_name']) ?></strong></td>
              <td><?= e($catLabel) ?></td>
              <td><span class="badge <?= $badgeClass ?>"><?= $stockNum ?></span></td>
              <td>
                <?php if ($variants !== []): ?>
                  <div class="variant-stock-pills">
                    <?php foreach ($variants as $v): ?>
                      <?php
                        $vs = (int) $v['stock'];
                        $vCls = $vs <= 0 ? 'is-out' : ($vs <= 2 ? 'is-low' : '');
                      ?>
                      <span class="variant-stock-pill <?= $vCls ?>"><?= e((string) $v['size']) ?>: <?= $vs ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <span class="table-subtext"><?= e($isId ? 'Tanpa varian ukuran' : 'No size variants') ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($prod['has_variants'])): ?>
                  <a class="btn btn-secondary" href="products.php?edit=<?= (int) $prod['product_id'] ?>"><?= e(t('admin.inventory.edit_variants')) ?></a>
                <?php else: ?>
                  <form method="POST" action="update_stock.php" style="display:flex;gap:8px;max-width:220px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                    <input type="number" name="stock" min="0" value="<?= $stockNum ?>" required>
                    <button type="submit" class="btn"><?= e(t('common.save')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr id="inventory-live-empty" class="live-empty-row" hidden>
            <td colspan="5"><?= e($isId ? 'Tidak ada produk yang cocok dengan pencarian.' : 'No products match your search.') ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var searchInput = document.getElementById('inventory-live-search');
  var clearBtn = document.getElementById('inventory-search-clear');
  var countEl = document.getElementById('inventory-live-count');
  var emptyRow = document.getElementById('inventory-live-empty');
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-inv-row]'));

  var filterRows = function () {
    var q = searchInput ? String(searchInput.value || '').trim().toLowerCase() : '';
    var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
    if (clearBtn) clearBtn.hidden = q === '';
    var visible = 0;
    rows.forEach(function (row) {
      var blob = row.getAttribute('data-search') || '';
      var ok = tokens.every(function (tok) { return blob.indexOf(tok) !== -1; });
      row.hidden = !ok;
      if (ok) visible++;
    });
    if (emptyRow) emptyRow.hidden = visible > 0 || rows.length === 0;
    if (countEl && rows.length > 0) {
      countEl.textContent = tokens.length > 0
        ? (isId ? 'Menampilkan ' + visible + ' dari ' + rows.length + ' produk' : 'Showing ' + visible + ' of ' + rows.length + ' products')
        : (rows.length + (isId ? ' produk' : ' products'));
    }
  };

  if (searchInput) searchInput.addEventListener('input', filterRows);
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
