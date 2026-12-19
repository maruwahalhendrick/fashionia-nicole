<?php
$pageTitle = t('admin.nav.orders');
$activeMenu = 'orders';
$filters = $data['filters'] ?? [];
$orders = $data['orders'] ?? [];
$isId = function_exists('current_lang') && current_lang() === 'id';

$statusCounts = ['' => count($orders)];
foreach (($data['order_statuses'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']) as $st) {
    $statusCounts[$st] = 0;
}
foreach ($orders as $ord) {
    $st = (string) ($ord['order_status'] ?? 'Pending');
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    }
}
ob_start();
?>
<div class="card order-filter-card">
  <div class="card-heading">
    <div><p class="eyebrow"><?= e(t('admin.orders.eyebrow')) ?></p><h2><?= e(t('admin.orders.heading')) ?></h2></div>
    <span class="record-count" id="orders-live-count"><?= e(t('admin.orders.count', [':count' => count($orders)])) ?></span>
  </div>
  <form method="GET" action="orders.php" class="order-filter-form" id="orders-filter-form">
    <div>
      <label for="order-search"><?= e(t('admin.orders.search')) ?></label>
      <div class="live-search-wrap">
        <input id="order-search" type="search" name="search" value="<?= e($filters['search'] ?? '') ?>"
               placeholder="<?= e($isId ? 'Ketik kode pesanan, nama user, penerima, barang, atau resi...' : 'Type order code, customer, recipient, item, or tracking...') ?>"
               autocomplete="off">
        <button type="button" class="live-search-clear" id="order-search-clear" aria-label="<?= e($isId ? 'Bersihkan pencarian' : 'Clear search') ?>" hidden>&times;</button>
      </div>
    </div>
    <div>
      <label for="order-status-filter"><?= e(t('admin.orders.delivery_status')) ?></label>
      <select id="order-status-filter" name="status">
        <option value=""><?= e(t('admin.orders.all_statuses')) ?></option>
        <?php foreach (($data['order_statuses'] ?? []) as $status): ?>
          <option value="<?= e($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= e(status_label((string) $status)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="payment-status-filter"><?= e(t('admin.orders.payment_status')) ?></label>
      <select id="payment-status-filter" name="payment_status">
        <option value=""><?= e(t('admin.orders.all_payments')) ?></option>
        <?php foreach (($data['payment_statuses'] ?? []) as $status): ?>
          <option value="<?= e($status) ?>" <?= ($filters['payment_status'] ?? '') === $status ? 'selected' : '' ?>><?= e(status_label((string) $status)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn"><?= e(t('common.apply')) ?></button>
      <a class="btn btn-secondary" href="orders.php"><?= e(t('common.reset')) ?></a>
    </div>
  </form>

  <?php if (!empty($orders)): ?>
    <div class="quick-status-pills" id="orders-quick-pills" role="group" aria-label="<?= e($isId ? 'Filter cepat status' : 'Quick status filter') ?>">
      <button type="button" class="status-pill-btn <?= ($filters['status'] ?? '') === '' ? 'active' : '' ?>" data-status-pill="">
        <?= e($isId ? 'Semua' : 'All') ?> <span class="status-pill-count"><?= (int) $statusCounts[''] ?></span>
      </button>
      <?php foreach (($data['order_statuses'] ?? []) as $status): ?>
        <button type="button" class="status-pill-btn <?= ($filters['status'] ?? '') === $status ? 'active' : '' ?>" data-status-pill="<?= e($status) ?>">
          <?= e(status_label((string) $status)) ?> <span class="status-pill-count"><?= (int) ($statusCounts[$status] ?? 0) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php if (empty($orders)): ?>
  <div class="card empty-state"><h3><?= e(t('admin.orders.empty')) ?></h3><p><?= e(t('admin.orders.empty_hint')) ?></p></div>
<?php else: ?>
  <div class="card order-list-card">
    <div class="table-responsive">
      <table>
        <thead><tr><th><?= e(t('admin.orders.col_order')) ?></th><th><?= e(t('admin.orders.col_customer')) ?></th><th><?= e(t('admin.orders.col_total_payment')) ?></th><th><?= e(t('admin.orders.col_status')) ?></th><th><?= e(t('admin.orders.col_update')) ?></th><th><?= e(t('admin.orders.col_details')) ?></th></tr></thead>
        <tbody id="orders-table-body">
        <?php foreach ($orders as $order): ?>
          <?php
            $itemNames = [];
            foreach (($order['items'] ?? []) as $it) {
                $itemNames[] = (string) ($it['product_name'] ?? '');
            }
            $searchBlob = strtolower(trim(implode(' ', [
                (string) ($order['order_number'] ?? ''),
                (string) ($order['full_name'] ?? ''),
                (string) ($order['email'] ?? ''),
                (string) ($order['recipient_name'] ?? ''),
                (string) ($order['phone'] ?? ''),
                (string) ($order['city'] ?? ''),
                (string) ($order['courier'] ?? ''),
                (string) ($order['tracking_number'] ?? ''),
                (string) ($order['payment_method'] ?? ''),
                implode(' ', $itemNames),
            ])));
            $rowOrderStatus = (string) ($order['order_status'] ?? 'Pending');
            $rowPaymentStatus = (string) ($order['payment_status'] ?? 'Pending');
          ?>
          <tr data-order-row
              data-search="<?= e($searchBlob) ?>"
              data-order-status="<?= e($rowOrderStatus) ?>"
              data-payment-status="<?= e($rowPaymentStatus) ?>">
            <td>
              <strong><?= e($order['order_number']) ?></strong>
              <div class="table-subtext"><?= e($order['created_at']) ?></div>
              <?php if (!empty($order['tracking_number'])): ?>
                <div class="table-subtext"><?= e((string) ($order['courier'] ?? '')) ?> · <?= e((string) $order['tracking_number']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <strong><?= e($order['full_name']) ?></strong>
              <div class="table-subtext"><?= e($order['email']) ?></div>
              <?php if (!empty($order['recipient_name']) && strcasecmp((string) $order['recipient_name'], (string) $order['full_name']) !== 0): ?>
                <div class="table-subtext"><?= e($isId ? 'Penerima: ' : 'Recipient: ') ?><?= e($order['recipient_name']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <strong><?= format_rupiah($order['total_amount']) ?></strong>
              <div class="table-subtext"><?= e(payment_method_label((string) ($order['payment_method'] ?? 'COD'))) ?></div>
              <?php if (!empty($order['proof_image'])): ?>
                <a class="proof-indicator" href="../uploads/proofs/<?= e($order['proof_image']) ?>" target="_blank" rel="noopener">
                  &#10003; <?= e($isId ? 'Bukti bayar ada' : 'Payment proof') ?>
                </a>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge badge-<?= strtolower(e($rowPaymentStatus)) ?>"><?= e(status_label($rowPaymentStatus)) ?></span>
              <div class="order-status-line"><span class="badge badge-<?= strtolower(e($rowOrderStatus)) ?>"><?= e(status_label($rowOrderStatus)) ?></span></div>
            </td>
            <td>
              <form method="POST" action="orders.php" class="order-update-form" data-current-status="<?= e($rowOrderStatus) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                <select name="payment_status" aria-label="<?= e(t('admin.orders.aria_payment', [':order' => (string) $order['order_number']])) ?>">
                  <?php foreach (($data['payment_statuses'] ?? ['Pending', 'Paid', 'Failed']) as $status): ?>
                    <option value="<?= e($status) ?>" <?= $rowPaymentStatus === $status ? 'selected' : '' ?>><?= e(status_label((string) $status)) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="order_status" aria-label="<?= e(t('admin.orders.aria_order', [':order' => (string) $order['order_number']])) ?>">
                  <?php foreach (($data['order_statuses'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']) as $status): ?>
                    <option value="<?= e($status) ?>" <?= $rowOrderStatus === $status ? 'selected' : '' ?>><?= e(status_label((string) $status)) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="order-tracking-fields">
                  <input type="text" name="courier" value="<?= e((string) ($order['courier'] ?? '')) ?>" maxlength="50" placeholder="<?= e(t('admin.orders.courier_placeholder')) ?>" aria-label="<?= e(t('admin.orders.courier_short')) ?>">
                  <input type="text" name="tracking_number" value="<?= e((string) ($order['tracking_number'] ?? '')) ?>" maxlength="100" placeholder="<?= e(t('admin.orders.tracking_placeholder')) ?>" aria-label="<?= e(t('admin.orders.tracking_short')) ?>">
                </div>
                <button type="submit" class="btn"><?= e(t('common.save')) ?></button>
              </form>
            </td>
            <td>
              <details class="order-details">
                <summary><?= e(t('admin.orders.view_details')) ?></summary>
                <div class="order-details-panel">
                  <h4><?= e(t('admin.orders.items')) ?></h4>
                  <?php if (!empty($order['items'])): ?>
                    <ul class="order-item-list">
                      <?php foreach ($order['items'] as $item): ?>
                        <li><span><?= e($item['product_name']) ?> × <?= (int) $item['quantity'] ?><?php if (!empty($item['selected_size'])): ?> · <?= e($item['selected_size']) ?><?php endif; ?><?php if (!empty($item['selected_color'])): ?> · <?= e($item['selected_color']) ?><?php endif; ?></span><strong><?= format_rupiah((float) $item['price'] * (int) $item['quantity']) ?></strong></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <p class="table-subtext"><?= e(t('admin.orders.no_items')) ?></p>
                  <?php endif; ?>
                  <h4><?= e(t('admin.orders.address')) ?></h4>
                  <p><?= e($order['recipient_name'] ?? $order['full_name']) ?> · <?= e($order['phone'] ?? '-') ?></p>
                  <p><?= e($order['full_address'] ?? '-') ?>, <?= e($order['city'] ?? '-') ?></p>
                  <?php if (!empty($order['voucher_code'])): ?><p class="table-subtext"><?= e(t('admin.orders.voucher_discount', [':code' => (string) $order['voucher_code'], ':amount' => format_rupiah($order['discount_amount'] ?? 0)])) ?></p><?php endif; ?>

                  <h4><?= e(t('admin.orders.shipping')) ?></h4>
                  <p><?= e(shipping_method_label((string) ($order['shipping_method'] ?? 'pickup'))) ?> · <?= format_rupiah($order['shipping_cost'] ?? 0) ?></p>
                  <?php if (!empty($order['tracking_number'])): ?>
                    <p><?= e(t('shipping.courier')) ?>: <?= e((string) ($order['courier'] ?? '-')) ?> · <?= e(t('shipping.tracking')) ?>: <strong><?= e((string) $order['tracking_number']) ?></strong></p>
                  <?php endif; ?>

                  <h4><?= e(t('admin.orders.proof')) ?></h4>
                  <?php if (!empty($order['proof_image'])): ?>
                    <a href="../uploads/proofs/<?= e($order['proof_image']) ?>" target="_blank" rel="noopener">
                      <img class="proof-thumb" src="../uploads/proofs/<?= e($order['proof_image']) ?>" alt="<?= e(t('admin.orders.proof')) ?>">
                    </a>
                  <?php else: ?>
                    <p class="table-subtext"><?= e(t('admin.orders.no_proof')) ?></p>
                  <?php endif; ?>

                  <h4><?= e(t('admin.orders.logs')) ?></h4>
                  <?php if (!empty($order['logs'])): ?>
                    <ol class="status-timeline compact">
                      <?php foreach ($order['logs'] as $log): ?>
                        <li>
                          <span class="badge badge-<?= strtolower(e($log['status'])) ?>"><?= e(status_label((string) $log['status'])) ?></span>
                          <span class="status-timeline-note"><?= e((string) ($log['note'] ?? '')) ?></span>
                          <small><?= e((string) $log['created_at']) ?></small>
                        </li>
                      <?php endforeach; ?>
                    </ol>
                  <?php else: ?>
                    <p class="table-subtext"><?= e(t('order.status_log_empty')) ?></p>
                  <?php endif; ?>
                </div>
              </details>
            </td>
          </tr>
        <?php endforeach; ?>
        <tr id="orders-live-empty" class="live-empty-row" hidden>
          <td colspan="6">
            <strong><?= e($isId ? 'Tidak ada pesanan yang cocok dengan pencarian.' : 'No orders match your live search.') ?></strong>
            <div style="margin-top:8px;">
              <button type="button" class="btn btn-secondary btn-xs" id="orders-live-reset"><?= e($isId ? 'Tampilkan semua pesanan' : 'Show all orders') ?></button>
            </div>
          </td>
        </tr>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var searchInput = document.getElementById('order-search');
  var clearBtn = document.getElementById('order-search-clear');
  var statusSelect = document.getElementById('order-status-filter');
  var paymentSelect = document.getElementById('payment-status-filter');
  var countEl = document.getElementById('orders-live-count');
  var emptyRow = document.getElementById('orders-live-empty');
  var resetLiveBtn = document.getElementById('orders-live-reset');
  var pills = Array.prototype.slice.call(document.querySelectorAll('[data-status-pill]'));
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-order-row]'));

  var syncPills = function (activeStatus) {
    pills.forEach(function (p) {
      p.classList.toggle('active', (p.getAttribute('data-status-pill') || '') === activeStatus);
    });
  };

  var applyLiveFilter = function () {
    var q = searchInput ? String(searchInput.value || '').trim().toLowerCase() : '';
    var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
    var stFilter = statusSelect ? String(statusSelect.value || '') : '';
    var payFilter = paymentSelect ? String(paymentSelect.value || '') : '';

    if (clearBtn) clearBtn.hidden = q === '';
    syncPills(stFilter);

    var visible = 0;
    rows.forEach(function (row) {
      var blob = row.getAttribute('data-search') || '';
      var rStatus = row.getAttribute('data-order-status') || '';
      var rPay = row.getAttribute('data-payment-status') || '';

      var matchesText = tokens.every(function (tok) { return blob.indexOf(tok) !== -1; });
      var matchesStatus = !stFilter || rStatus === stFilter;
      var matchesPay = !payFilter || rPay === payFilter;
      var show = matchesText && matchesStatus && matchesPay;
      row.hidden = !show;
      if (show) visible++;
    });

    if (emptyRow) emptyRow.hidden = visible > 0 || rows.length === 0;
    if (countEl && rows.length > 0) {
      countEl.textContent = (tokens.length > 0 || stFilter || payFilter)
        ? (isId ? 'Menampilkan ' + visible + ' dari ' + rows.length + ' pesanan' : 'Showing ' + visible + ' of ' + rows.length + ' orders')
        : (isId ? rows.length + ' pesanan' : rows.length + ' orders');
    }
  };

  if (searchInput) {
    searchInput.addEventListener('input', applyLiveFilter);
  }
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      if (searchInput) {
        searchInput.value = '';
        searchInput.focus();
      }
      applyLiveFilter();
    });
  }
  if (statusSelect) statusSelect.addEventListener('change', applyLiveFilter);
  if (paymentSelect) paymentSelect.addEventListener('change', applyLiveFilter);

  pills.forEach(function (pill) {
    pill.addEventListener('click', function () {
      var val = pill.getAttribute('data-status-pill') || '';
      if (statusSelect) statusSelect.value = val;
      applyLiveFilter();
    });
  });

  if (resetLiveBtn) {
    resetLiveBtn.addEventListener('click', function () {
      if (searchInput) searchInput.value = '';
      if (statusSelect) statusSelect.value = '';
      if (paymentSelect) paymentSelect.value = '';
      applyLiveFilter();
    });
  }

  // Confirm before cancelling an order (irreversible + restores stock)
  Array.prototype.slice.call(document.querySelectorAll('.order-update-form')).forEach(function (frm) {
    frm.addEventListener('submit', function (ev) {
      var prev = frm.getAttribute('data-current-status') || '';
      var sel = frm.querySelector('select[name="order_status"]');
      if (sel && sel.value === 'Cancelled' && prev !== 'Cancelled') {
        var msg = isId
          ? 'Yakin membatalkan pesanan ini? Stok produk akan dikembalikan otomatis dan status Batal tidak bisa diubah lagi.'
          : 'Cancel this order? Product stock will be restored automatically and Cancelled status cannot be undone.';
        if (!window.confirm(msg)) {
          ev.preventDefault();
        }
      }
    });
  });

  applyLiveFilter();
})();
</script>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
