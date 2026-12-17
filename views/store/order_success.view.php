<?php
$pageTitle = t('order_success.title');
require APP_ROOT . '/views/layouts/store_header.php';
$order = $data['order'] ?? null;
?>

<div class="card" style="max-width:600px;margin:0 auto;text-align:center;padding:32px;">
  <?php if (!$order): ?>
    <h2><?= e(t('order_success.not_found')) ?></h2>
    <p style="margin-top:16px;"><a class="btn" href="my_orders.php"><?= e(t('order_success.view_orders')) ?></a></p>
  <?php else: ?>
    <h1 style="color:var(--brand-primary);margin-bottom:10px;"><?= e(t('order_success.heading')) ?></h1>
    <p style="margin-bottom:16px;"><?= e(t('order_success.order_number')) ?> <strong><?= e($order['order_number']) ?></strong></p>
    <p style="margin-bottom:8px;"><?= e(t('order_success.total')) ?> <strong><?= format_rupiah($order['total_amount']) ?></strong></p>
    <p style="margin-bottom:20px;"><?= e(t('order_success.payment_method')) ?> <strong><?= e(payment_method_label((string) ($order['payment_method'] ?? 'COD'))) ?></strong> (<?= e(status_label((string) ($order['payment_status'] ?? 'Pending'))) ?>)</p>
    <?php $paymentOrder = $order; require APP_ROOT . '/views/store/_payment_details.view.php'; ?>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:16px;">
      <a class="btn" href="track_order.php?order=<?= urlencode((string) $order['order_number']) ?>"><?= e(t('order_success.track')) ?></a>
      <a class="btn btn-secondary" href="my_orders.php"><?= e(t('order_success.history')) ?></a>
    </div>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
