<?php
$pageTitle = t('admin.nav.customers');
$activeMenu = 'customers';
$searchAction = '';
$customers = $data['customers'] ?? [];
$searchVal = (string) ($data['filters']['search'] ?? '');
$isId = function_exists('current_lang') && current_lang() === 'id';
ob_start();
?>
<div class="card">
  <div class="list-toolbar">
    <div>
      <h3 style="margin:0;"><?= e(t('admin.customers.heading')) ?></h3>
      <span class="record-count" id="customers-live-count"><?= count($customers) ?> <?= e($isId ? 'pelanggan' : 'customers') ?></span>
    </div>
    <form method="GET" action="customers.php" class="list-filter-form">
      <div class="live-search-wrap">
        <input id="customers-live-search" type="search" name="search" value="<?= e($searchVal) ?>"
               placeholder="<?= e($isId ? 'Ketik nama pelanggan, email, atau nomor HP...' : 'Type customer name, email, or phone...') ?>"
               autocomplete="off">
        <button type="button" class="live-search-clear" id="customers-search-clear" aria-label="<?= e($isId ? 'Bersihkan pencarian' : 'Clear search') ?>" hidden>&times;</button>
      </div>
    </form>
  </div>

  <?php if (empty($customers)): ?>
    <div class="empty-state"><p><?= e($isId ? 'Belum ada data pelanggan.' : 'No customers found.') ?></p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table>
        <thead>
          <tr>
            <th><?= e(t('admin.customers.col_name')) ?></th>
            <th><?= e(t('admin.customers.col_email')) ?></th>
            <th><?= e(t('admin.customers.col_phone')) ?></th>
            <th><?= e(t('admin.customers.col_total_orders')) ?></th>
            <th><?= e(t('admin.customers.col_total_spent')) ?></th>
            <th><?= e(t('admin.customers.col_registered')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $cust): ?>
            <?php
              $cSearch = strtolower(trim(implode(' ', [
                  (string) ($cust['full_name'] ?? ''),
                  (string) ($cust['email'] ?? ''),
                  (string) ($cust['phone'] ?? ''),
                  (string) ($cust['created_at'] ?? ''),
              ])));
            ?>
            <tr data-customer-row data-search="<?= e($cSearch) ?>">
              <td><strong><?= e($cust['full_name']) ?></strong></td>
              <td><?= e($cust['email']) ?></td>
              <td><?= e($cust['phone'] ?? '-') ?></td>
              <td><?= (int) $cust['total_orders'] ?></td>
              <td><?= format_rupiah($cust['total_spent']) ?></td>
              <td><?= e($cust['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          <tr id="customers-live-empty" class="live-empty-row" hidden>
            <td colspan="6"><?= e($isId ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'No customers match your search.') ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var searchInput = document.getElementById('customers-live-search');
  var clearBtn = document.getElementById('customers-search-clear');
  var countEl = document.getElementById('customers-live-count');
  var emptyRow = document.getElementById('customers-live-empty');
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-customer-row]'));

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
        ? (isId ? 'Menampilkan ' + visible + ' dari ' + rows.length + ' pelanggan' : 'Showing ' + visible + ' of ' + rows.length + ' customers')
        : (rows.length + (isId ? ' pelanggan' : ' customers'));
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
