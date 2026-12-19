<?php
$pageTitle = t('admin.nav.delivery');
$activeMenu = 'delivery';
$searchAction = 'logistics.php';
$searchPlaceholder = t('admin.delivery.search_placeholder');
$deliveries = $data['deliveries'] ?? [];
$searchVal = (string) ($data['filters']['search'] ?? '');
$isId = function_exists('current_lang') && current_lang() === 'id';
ob_start();
?>
<div class="card">
  <div class="list-toolbar">
    <div>
      <h3 style="margin:0;"><?= e(t('admin.delivery.heading')) ?></h3>
      <span class="record-count" id="delivery-live-count"><?= count($deliveries) ?> <?= e($isId ? 'pengiriman' : 'deliveries') ?></span>
    </div>
    <form method="GET" action="logistics.php" class="list-filter-form" id="delivery-filter-form">
      <div class="live-search-wrap">
        <input id="delivery-live-search" type="search" name="search" value="<?= e($searchVal) ?>"
               placeholder="<?= e($isId ? 'Ketik kode pesanan, nama user/penerima, kota, barang, atau resi...' : 'Type order code, customer, recipient, city, item, or tracking...') ?>"
               autocomplete="off" style="min-width:260px;">
        <button type="button" class="live-search-clear" id="delivery-search-clear" aria-label="<?= e($isId ? 'Bersihkan pencarian' : 'Clear search') ?>" hidden>&times;</button>
      </div>
      <select id="delivery-status-filter" aria-label="<?= e(t('admin.delivery.col_status')) ?>">
        <option value=""><?= e($isId ? 'Semua Status' : 'All Statuses') ?></option>
        <?php foreach (($data['delivery_statuses'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered']) as $st): ?>
          <option value="<?= e($st) ?>"><?= e(status_label((string) $st)) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('admin.delivery.col_order')) ?></th>
          <th><?= e(t('admin.delivery.col_recipient')) ?></th>
          <th><?= e(t('admin.delivery.col_phone')) ?></th>
          <th><?= e(t('admin.delivery.col_address')) ?></th>
          <th><?= e($isId ? 'Kurir & Resi' : 'Courier & Tracking') ?></th>
          <th><?= e(t('admin.delivery.col_status')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($deliveries as $d): ?>
          <?php
            $dSearch = strtolower(trim(implode(' ', [
                (string) ($d['order_number'] ?? ''),
                (string) ($d['full_name'] ?? ''),
                (string) ($d['email'] ?? ''),
                (string) ($d['recipient_name'] ?? ''),
                (string) ($d['phone'] ?? ''),
                (string) ($d['full_address'] ?? ''),
                (string) ($d['city'] ?? ''),
                (string) ($d['courier'] ?? ''),
                (string) ($d['tracking_number'] ?? ''),
                implode(' ', (array) ($d['item_names'] ?? [])),
            ])));
            $dStatus = (string) ($d['order_status'] ?? 'Pending');
          ?>
          <tr data-delivery-row data-search="<?= e($dSearch) ?>" data-status="<?= e($dStatus) ?>">
            <td>
              <a href="orders.php?search=<?= urlencode((string) $d['order_number']) ?>" style="font-weight:700;color:var(--brand-primary);text-decoration:none;"><?= e($d['order_number']) ?></a>
              <div class="table-subtext"><?= e($d['created_at']) ?></div>
            </td>
            <td>
              <strong><?= e($d['recipient_name'] ?? $d['full_name']) ?></strong>
              <?php if (!empty($d['full_name']) && strcasecmp((string) ($d['recipient_name'] ?? ''), (string) $d['full_name']) !== 0): ?>
                <div class="table-subtext"><?= e($isId ? 'Akun: ' : 'User: ') ?><?= e($d['full_name']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= e($d['phone'] ?? '-') ?></td>
            <td><?= e(trim(($d['full_address'] ?? '') . ', ' . ($d['city'] ?? ''), ', ')) ?></td>
            <td>
              <?php if (!empty($d['tracking_number'])): ?>
                <strong><?= e((string) ($d['courier'] ?? '-')) ?></strong>
                <div class="table-subtext"><?= e((string) $d['tracking_number']) ?></div>
              <?php else: ?>
                <span class="table-subtext"><?= e($isId ? 'Belum diisi' : 'Not set') ?></span>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-<?= strtolower(e($dStatus)) ?>"><?= e(status_label($dStatus)) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <tr id="delivery-live-empty" class="live-empty-row" hidden>
          <td colspan="6"><?= e($isId ? 'Tidak ada data pengiriman yang cocok.' : 'No deliveries match your search.') ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var searchInput = document.getElementById('delivery-live-search');
  var clearBtn = document.getElementById('delivery-search-clear');
  var statusSelect = document.getElementById('delivery-status-filter');
  var countEl = document.getElementById('delivery-live-count');
  var emptyRow = document.getElementById('delivery-live-empty');
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-delivery-row]'));

  var filterRows = function () {
    var q = searchInput ? String(searchInput.value || '').trim().toLowerCase() : '';
    var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
    var st = statusSelect ? String(statusSelect.value || '') : '';
    if (clearBtn) clearBtn.hidden = q === '';

    var visible = 0;
    rows.forEach(function (row) {
      var blob = row.getAttribute('data-search') || '';
      var rSt = row.getAttribute('data-status') || '';
      var ok = tokens.every(function (tok) { return blob.indexOf(tok) !== -1; }) && (!st || rSt === st);
      row.hidden = !ok;
      if (ok) visible++;
    });

    if (emptyRow) emptyRow.hidden = visible > 0 || rows.length === 0;
    if (countEl) {
      countEl.textContent = (tokens.length > 0 || st)
        ? (isId ? 'Menampilkan ' + visible + ' dari ' + rows.length + ' pengiriman' : 'Showing ' + visible + ' of ' + rows.length + ' deliveries')
        : (rows.length + (isId ? ' pengiriman' : ' deliveries'));
    }
  };

  if (searchInput) searchInput.addEventListener('input', filterRows);
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      if (searchInput) { searchInput.value = ''; searchInput.focus(); }
      filterRows();
    });
  }
  if (statusSelect) statusSelect.addEventListener('change', filterRows);
  filterRows();
})();
</script>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
