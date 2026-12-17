<?php
$paymentOrder = $paymentOrder ?? ($order ?? null);
$method = (string) ($paymentOrder['payment_method'] ?? '');
$showDetails = $paymentOrder && in_array($method, ['Bank Transfer', 'E-Wallet'], true);
?>
<?php if ($showDetails): ?>
  <?php if ($method === 'Bank Transfer'): ?>
    <div class="payment-detail-box">
      <h3><?= e(t('payment.mock_heading')) ?> — <?= e(payment_method_label($method)) ?></h3>
      <dl class="payment-detail-list">
        <div><dt><?= e(t('payment.bank_name')) ?></dt><dd>BCA</dd></div>
        <div><dt><?= e(t('payment.va_number')) ?></dt><dd><strong><?= e(mock_va_number((string) $paymentOrder['order_number'])) ?></strong></dd></div>
        <div><dt><?= e(t('payment.account_number')) ?></dt><dd><?= e(mock_bank_account_number()) ?></dd></div>
        <div><dt><?= e(t('payment.account_name')) ?></dt><dd>PT Fashionia Indonesia</dd></div>
        <div><dt><?= e(t('payment.amount')) ?></dt><dd><strong><?= format_rupiah($paymentOrder['total_amount']) ?></strong></dd></div>
      </dl>
      <p class="field-note"><?= e(t('payment.mock_note_bank')) ?></p>
    </div>
  <?php else: ?>
    <div class="payment-detail-box">
      <h3><?= e(t('payment.mock_heading')) ?> — <?= e(payment_method_label($method)) ?> / QRIS</h3>
      <div class="payment-qr" data-qr-payload="<?= e(mock_qr_payload($paymentOrder)) ?>" aria-label="<?= e(t('payment.qr_label')) ?>"></div>
      <p class="field-note"><strong><?= e(t('payment.amount')) ?>:</strong> <?= format_rupiah($paymentOrder['total_amount']) ?></p>
      <p class="field-note"><?= e(t('payment.mock_note_qr')) ?></p>
    </div>
  <?php endif; ?>
<?php endif; ?>
