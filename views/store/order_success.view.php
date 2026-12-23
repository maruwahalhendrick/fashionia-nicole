<?php
$pageTitle = t('order_success.title');
require APP_ROOT . '/views/layouts/store_header.php';
$order = $data['order'] ?? null;
?>

<div class="card" style="max-width:640px;margin:0 auto;text-align:center;padding:32px;">
  <?php if (!$order): ?>
    <h2><?= e(t('order_success.not_found')) ?></h2>
    <p style="margin-top:16px;"><a class="btn" href="my_orders.php"><?= e(t('order_success.view_orders')) ?></a></p>
  <?php else: ?>
    <h1 style="color:var(--brand-primary);margin-bottom:10px;"><?= e(t('order_success.heading')) ?></h1>
    <p style="margin-bottom:12px;"><?= e(t('order_success.order_number')) ?> <strong><?= e($order['order_number']) ?></strong></p>
    <div class="order-total-breakdown">
      <div><span><?= e(t('order_success.subtotal')) ?></span><span><?= format_rupiah((float) $order['total_amount'] + (float) ($order['discount_amount'] ?? 0) - (float) ($order['shipping_cost'] ?? 0)) ?></span></div>
      <?php if (!empty($order['discount_amount']) && (float) $order['discount_amount'] > 0): ?>
        <div><span><?= e(t('admin.orders.voucher_discount', [':code' => (string) ($order['voucher_code'] ?? '-'), ':amount' => format_rupiah($order['discount_amount'])])) ?></span><span>-<?= format_rupiah($order['discount_amount']) ?></span></div>
      <?php endif; ?>
      <div><span><?= e(t('shipping.method')) ?> · <?= e(shipping_method_label((string) ($order['shipping_method'] ?? 'pickup'))) ?></span><span><?= format_rupiah($order['shipping_cost'] ?? 0) ?></span></div>
      <div class="order-total-final"><span><?= e(t('order_success.total')) ?></span><strong><?= format_rupiah($order['total_amount']) ?></strong></div>
    </div>
    <p style="margin:14px 0 8px;"><?= e(t('order_success.payment_method')) ?> <strong><?= e(payment_method_label((string) ($order['payment_method'] ?? 'COD'))) ?></strong> (<?= e(status_label((string) ($order['payment_status'] ?? 'Pending'))) ?>)</p>
    <?php $paymentOrder = $order; require APP_ROOT . '/views/store/_payment_details.view.php'; ?>

    <?php
      $method = (string) ($order['payment_method'] ?? 'COD');
      $proofBlocked = (($order['order_status'] ?? '') === 'Cancelled')
          || (($order['payment_status'] ?? 'Pending') === 'Failed')
          || is_payment_expired($order);
    ?>
    <?php if (in_array($method, ['Bank Transfer', 'E-Wallet'], true) && !$proofBlocked): ?>
      <div class="proof-box">
        <h2 style="font-size:17px;margin-bottom:6px;"><?= e(t('order_success.upload_heading')) ?></h2>
        <p class="field-note" style="margin-bottom:10px;"><?= e(t('order_success.upload_hint')) ?></p>
        <?php if (!empty($order['proof_image'])): ?>
          <p class="proof-preview">
            <img src="uploads/proofs/<?= e($order['proof_image']) ?>" alt="<?= e(t('order_success.proof_saved')) ?>" class="proof-thumb">
            <span><?= e(t('order_success.proof_saved')) ?></span>
          </p>
        <?php endif; ?>
        <form action="upload_payment_proof.php" method="POST" enctype="multipart/form-data" class="proof-form">
          <?= csrf_field() ?>
          <input type="hidden" name="order_number" value="<?= e($order['order_number']) ?>">
          <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
          <button type="submit" class="btn btn-secondary"><?= e(t('order_success.upload_button')) ?></button>
        </form>
      </div>
    <?php endif; ?>

    <div class="order-success-actions">
      <a class="btn" href="track_order.php?order=<?= urlencode((string) $order['order_number']) ?>"><?= e(t('order_success.track')) ?></a>
      <a class="btn btn-secondary" href="my_orders.php"><?= e(t('order_success.history')) ?></a>
      <a class="btn btn-secondary btn-wa" target="_blank" rel="noopener"
         href="<?= e(whatsapp_url(t('order_success.wa_message', [':order' => (string) $order['order_number']]))) ?>"><?= e(t('order_success.help')) ?></a>
    </div>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
