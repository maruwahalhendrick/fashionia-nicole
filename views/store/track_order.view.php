<?php
$pageTitle = t('track.title');
require APP_ROOT . '/views/layouts/store_header.php';
$order = $data['order'] ?? null;
$queryOrder = (string) ($data['query_order'] ?? '');
$phone = (string) ($data['phone'] ?? '');
$isGuest = !empty($data['is_guest']);
$guestPhoneMissing = !empty($data['guest_phone_missing']);
$steps = $data['steps'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered'];
?>

<div class="card" style="max-width:760px;margin:0 auto;">
  <h1 style="margin-bottom:12px;"><?= e(t('track.heading')) ?></h1>
  <?php if ($isGuest): ?>
    <p class="field-note" style="margin-bottom:12px;"><?= e(t('track.guest_note')) ?></p>
  <?php endif; ?>
  <form method="GET" action="track_order.php" class="track-form">
    <input type="text" name="order" value="<?= e($queryOrder) ?>" placeholder="<?= e(t('track.placeholder')) ?>" required>
    <?php if ($isGuest): ?>
      <input type="tel" name="phone" value="<?= e($phone) ?>" placeholder="<?= e(t('track.phone_placeholder')) ?>" aria-label="<?= e(t('track.phone_label')) ?>" required>
    <?php endif; ?>
    <button type="submit" class="btn"><?= e(t('track.submit')) ?></button>
  </form>

  <?php if ($guestPhoneMissing): ?>
    <div class="alert alert-error"><?= e(t('track.guest_required')) ?></div>
  <?php elseif ($queryOrder !== '' && !$order): ?>
    <div class="alert alert-error"><?= e(t('track.not_found', [':order' => $queryOrder])) ?></div>
  <?php elseif ($order): ?>
    <?php $currentStatus = (string) $order['order_status']; $isCancelled = $currentStatus === 'Cancelled'; ?>
    <?php $currentIndex = array_search($currentStatus, $steps, true); ?>
    <div class="track-meta">
      <p><strong><?= e(t('track.order_number')) ?></strong> <?= e($order['order_number']) ?></p>
      <p><strong><?= e(t('track.status')) ?></strong> <span class="badge badge-<?= strtolower(e($currentStatus)) ?>"><?= e(status_label($currentStatus)) ?></span></p>
      <p><strong><?= e(t('track.payment')) ?></strong> <?= e(payment_method_label((string) ($order['payment_method'] ?? 'COD'))) ?> (<span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e(status_label((string) ($order['payment_status'] ?? 'Pending'))) ?></span>)</p>
      <p><strong><?= e(t('order.shipping_line')) ?></strong> <?= e(shipping_method_label((string) ($order['shipping_method'] ?? 'pickup'))) ?> · <?= format_rupiah($order['shipping_cost'] ?? 0) ?></p>
      <p><strong><?= e(t('track.total')) ?></strong> <?= format_rupiah($order['total_amount']) ?></p>
    </div>

    <?php if ($isCancelled): ?>
      <div class="alert alert-error"><?= e(t('track.cancelled_note')) ?></div>
    <?php else: ?>
      <div class="track-steps">
        <?php foreach ($steps as $idx => $step): ?>
          <?php
            $done = ($currentIndex !== false && $idx <= $currentIndex);
            $stepTime = '';
            foreach (($order['logs'] ?? []) as $log) {
                if (($log['status'] ?? '') === $step) {
                    $stepTime = (string) ($log['created_at'] ?? '');
                    break;
                }
            }
          ?>
          <div class="track-step <?= $done ? 'done' : '' ?>">
            <span><?= e(status_label((string) $step)) ?></span>
            <?php if ($stepTime !== ''): ?><small><?= e($stepTime) ?></small><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h2 class="track-section-title"><?= e(t('order.tracking_heading')) ?></h2>
    <div class="track-info-box">
      <p><strong><?= e(t('shipping.method')) ?>:</strong> <?= e(shipping_method_label((string) ($order['shipping_method'] ?? 'pickup'))) ?></p>
      <p><strong><?= e(t('shipping.courier')) ?>:</strong> <?= e(($order['courier'] ?? '') !== '' ? (string) $order['courier'] : '-') ?></p>
      <p><strong><?= e(t('shipping.tracking')) ?>:</strong>
        <?php if (!empty($order['tracking_number'])): ?><strong><?= e($order['tracking_number']) ?></strong><?php else: ?><span class="field-note"><?= e(t('shipping.not_shipped')) ?></span><?php endif; ?>
      </p>
    </div>

    <h2 class="track-section-title"><?= e(t('order.items_heading')) ?></h2>
    <ul class="track-item-list">
      <?php foreach (($order['items'] ?? []) as $item): ?>
        <li>
          <span>
            <?= e($item['product_name']) ?> × <?= (int) $item['quantity'] ?>
            <?php if (!empty($item['selected_size']) || !empty($item['selected_color'])): ?>
              <small class="cart-variant">
                <?php if (!empty($item['selected_size'])): ?><?= e(t('catalog.size')) ?>: <?= e($item['selected_size']) ?><?php endif; ?>
                <?php if (!empty($item['selected_size']) && !empty($item['selected_color'])): ?> · <?php endif; ?>
                <?php if (!empty($item['selected_color'])): ?><?= e(t('catalog.color')) ?>: <?= e($item['selected_color']) ?><?php endif; ?>
              </small>
            <?php endif; ?>
          </span>
          <strong><?= format_rupiah((float) $item['price'] * (int) $item['quantity']) ?></strong>
        </li>
      <?php endforeach; ?>
    </ul>

    <h2 class="track-section-title"><?= e(t('order.status_log')) ?></h2>
    <?php if (!empty($order['logs'])): ?>
      <ol class="status-timeline">
        <?php foreach ($order['logs'] as $log): ?>
          <li>
            <span class="badge badge-<?= strtolower(e($log['status'])) ?>"><?= e(status_label((string) $log['status'])) ?></span>
            <span class="status-timeline-note"><?= e((string) ($log['note'] ?? '')) ?></span>
            <small><?= e((string) $log['created_at']) ?></small>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?>
      <p class="field-note"><?= e(t('order.status_log_empty')) ?></p>
    <?php endif; ?>

    <?php $paymentOrder = $order; require APP_ROOT . '/views/store/_payment_details.view.php'; ?>

    <div class="order-success-actions" style="margin-top:16px;">
      <a class="btn btn-secondary btn-wa" target="_blank" rel="noopener"
         href="<?= e(whatsapp_url(t('order_success.wa_message', [':order' => (string) $order['order_number']]))) ?>"><?= e(t('order.help_wa')) ?></a>
    </div>
  <?php endif; ?>

  <p style="margin-top:16px;">
    <?php if ($isGuest): ?>
      <a href="index.php">&larr; <?= e(t('catalog.back_catalog')) ?></a>
    <?php else: ?>
      <a href="my_orders.php">&larr; <?= e(t('track.back')) ?></a>
    <?php endif; ?>
  </p>
</div>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
