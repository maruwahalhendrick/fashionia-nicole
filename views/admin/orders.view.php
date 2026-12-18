<?php
$pageTitle = t('admin.nav.orders');
$activeMenu = 'orders';
$filters = $data['filters'] ?? [];
ob_start();
?>
<div class="card order-filter-card">
  <div class="card-heading">
    <div><p class="eyebrow"><?= e(t('admin.orders.eyebrow')) ?></p><h2><?= e(t('admin.orders.heading')) ?></h2></div>
    <span class="record-count"><?= e(t('admin.orders.count', [':count' => count($data['orders'] ?? [])])) ?></span>
  </div>
  <form method="GET" action="orders.php" class="order-filter-form">
    <div>
      <label for="order-search"><?= e(t('admin.orders.search')) ?></label>
      <input id="order-search" type="search" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="<?= e(t('admin.orders.search_placeholder')) ?>">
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
    <div class="filter-actions"><button type="submit" class="btn"><?= e(t('common.apply')) ?></button><a class="btn btn-secondary" href="orders.php"><?= e(t('common.reset')) ?></a></div>
  </form>
</div>

<?php if (empty($data['orders'])): ?>
  <div class="card empty-state"><h3><?= e(t('admin.orders.empty')) ?></h3><p><?= e(t('admin.orders.empty_hint')) ?></p></div>
<?php else: ?>
  <div class="card order-list-card">
    <div class="table-responsive">
      <table>
        <thead><tr><th><?= e(t('admin.orders.col_order')) ?></th><th><?= e(t('admin.orders.col_customer')) ?></th><th><?= e(t('admin.orders.col_total_payment')) ?></th><th><?= e(t('admin.orders.col_status')) ?></th><th><?= e(t('admin.orders.col_update')) ?></th><th><?= e(t('admin.orders.col_details')) ?></th></tr></thead>
        <tbody>
        <?php foreach (($data['orders'] ?? []) as $order): ?>
          <tr>
            <td><strong><?= e($order['order_number']) ?></strong><div class="table-subtext"><?= e($order['created_at']) ?></div></td>
            <td><?= e($order['full_name']) ?><div class="table-subtext"><?= e($order['email']) ?></div></td>
            <td><strong><?= format_rupiah($order['total_amount']) ?></strong><div class="table-subtext"><?= e(payment_method_label((string) ($order['payment_method'] ?? 'COD'))) ?></div></td>
            <td><span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e(status_label((string) ($order['payment_status'] ?? 'Pending'))) ?></span><div class="order-status-line"><span class="badge badge-<?= strtolower(e($order['order_status'] ?? 'pending')) ?>"><?= e(status_label((string) ($order['order_status'] ?? 'Pending'))) ?></span></div></td>
            <td>
              <form method="POST" action="orders.php" class="order-update-form">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                <select name="payment_status" aria-label="<?= e(t('admin.orders.aria_payment', [':order' => (string) $order['order_number']])) ?>">
                  <?php foreach (($data['payment_statuses'] ?? ['Pending', 'Paid', 'Failed']) as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($order['payment_status'] ?? 'Pending') === $status ? 'selected' : '' ?>><?= e(status_label((string) $status)) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="order_status" aria-label="<?= e(t('admin.orders.aria_order', [':order' => (string) $order['order_number']])) ?>">
                  <?php foreach (($data['order_statuses'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']) as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($order['order_status'] ?? 'Pending') === $status ? 'selected' : '' ?>><?= e(status_label((string) $status)) ?></option>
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
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
