<?php
$pageTitle = t('orders.title');
require APP_ROOT . '/views/layouts/store_header.php';
$orders = $data['orders'] ?? [];
?>

<h1 style="margin-bottom:16px;"><?= e(t('orders.heading')) ?></h1>

<?php if (empty($orders)): ?>
  <div class="card" style="text-align:center;padding:36px;">
    <p style="margin-bottom:14px;"><?= e(t('orders.empty')) ?></p>
    <a class="btn" href="index.php"><?= e(t('orders.start')) ?></a>
  </div>
<?php else: ?>
  <?php foreach ($orders as $order): ?>
    <div class="card" style="margin-bottom:16px;">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;border-bottom:1px solid var(--border);padding-bottom:12px;margin-bottom:12px;">
        <div>
          <strong><?= e($order['order_number']) ?></strong>
          <div style="font-size:13px;color:var(--text-muted);"><?= e($order['created_at']) ?></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span class="badge badge-<?= strtolower(e($order['order_status'])) ?>"><?= e(status_label((string) $order['order_status'])) ?></span>
          <span class="badge badge-<?= strtolower(e($order['payment_status'])) ?>"><?= e(payment_method_label((string) $order['payment_method'])) ?>: <?= e(status_label((string) $order['payment_status'])) ?></span>
        </div>
      </div>

      <?php foreach ($order['items'] as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:6px 0;">
          <span>
            <?= e($item['product_name']) ?> &times; <?= (int) $item['quantity'] ?>
            <?php if (!empty($item['selected_size']) || !empty($item['selected_color'])): ?>
              <small class="cart-variant">
                <?php if (!empty($item['selected_size'])): ?><?= e(t('catalog.size')) ?>: <?= e($item['selected_size']) ?><?php endif; ?>
                <?php if (!empty($item['selected_size']) && !empty($item['selected_color'])): ?> · <?php endif; ?>
                <?php if (!empty($item['selected_color'])): ?><?= e(t('catalog.color')) ?>: <?= e($item['selected_color']) ?><?php endif; ?>
              </small>
            <?php endif; ?>
          </span>
          <span style="display:flex;align-items:center;gap:10px;"><?php if (($order['order_status'] ?? '') !== 'Cancelled' && !empty($item['product_id'])): ?><a class="link-btn" href="product_details.php?id=<?= (int) $item['product_id'] ?>#reviews"><?= e(t('reviews.write_cta')) ?></a><?php endif; ?><?= format_rupiah((float) $item['price'] * (int) $item['quantity']) ?></span>
        </div>
      <?php endforeach; ?>

      <div class="my-order-shipping">
        <span><?= e(t('shipping.method')) ?>: <?= e(shipping_method_label((string) ($order['shipping_method'] ?? 'pickup'))) ?> · <?= format_rupiah($order['shipping_cost'] ?? 0) ?></span>
        <?php if (!empty($order['tracking_number'])): ?>
          <span><?= e(t('shipping.courier')) ?>: <?= e((string) ($order['courier'] ?? '-')) ?> · <?= e(t('shipping.tracking')) ?>: <strong><?= e((string) $order['tracking_number']) ?></strong></span>
        <?php endif; ?>
      </div>

      <?php if (in_array($order['payment_method'], ['Bank Transfer', 'E-Wallet'], true)): ?>
        <details class="order-payment-details">
          <summary><?= e(t('payment.view_details')) ?></summary>
          <?php $paymentOrder = $order; require APP_ROOT . '/views/store/_payment_details.view.php'; ?>
        </details>
      <?php endif; ?>

      <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <strong class="price"><?= e(t('orders.total')) ?> <?= format_rupiah($order['total_amount']) ?></strong>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <?php if (in_array($order['payment_method'], ['Bank Transfer', 'E-Wallet'], true) && empty($order['proof_image']) && ($order['order_status'] ?? '') !== 'Cancelled'): ?>
            <a class="btn btn-secondary" href="order_success.php?order=<?= urlencode((string) $order['order_number']) ?>"><?= e(t('order_success.upload_button')) ?></a>
          <?php endif; ?>
          <a class="btn" href="track_order.php?order=<?= urlencode((string) $order['order_number']) ?>"><?= e(t('orders.track')) ?></a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
