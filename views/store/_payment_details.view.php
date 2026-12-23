<?php
$paymentOrder = $paymentOrder ?? ($order ?? null);
$method = (string) ($paymentOrder['payment_method'] ?? '');
$payStatus = (string) ($paymentOrder['payment_status'] ?? 'Pending');
$ordStatus = (string) ($paymentOrder['order_status'] ?? 'Pending');
$showDetails = $paymentOrder && in_array($method, ['Bank Transfer', 'E-Wallet'], true);
$expiresTs = $showDetails ? payment_expiry_timestamp($paymentOrder) : null;
$isExpired = $showDetails ? is_payment_expired($paymentOrder) : false;
$expiresFormatted = $expiresTs !== null ? date('d M Y, H:i', $expiresTs) . ' WIB' : '';
?>
<?php if ($showDetails): ?>
  <div class="payment-detail-box<?= $isExpired ? ' is-expired' : '' ?>" data-payment-box>
    <h3><?= e(t('payment.mock_heading')) ?> — <?= e(payment_method_label($method)) ?><?= $method === 'E-Wallet' ? ' / QRIS' : '' ?></h3>

    <?php if ($payStatus === 'Paid'): ?>
      <div class="payment-status-banner is-paid">
        <span class="badge badge-paid"><?= e(status_label('Paid')) ?></span>
        <span><?= e(t('payment.verified_note')) ?></span>
      </div>
    <?php elseif ($payStatus === 'Failed' || $ordStatus === 'Cancelled'): ?>
      <div class="payment-status-banner is-failed">
        <span class="badge badge-failed"><?= e(status_label($ordStatus === 'Cancelled' ? 'Cancelled' : 'Failed')) ?></span>
        <span><?= e(t('payment.cancelled_note')) ?></span>
      </div>
    <?php else: ?>
      <?php if ($expiresTs !== null): ?>
        <div class="payment-deadline-bar<?= $isExpired ? ' is-expired' : '' ?>"
             data-payment-countdown
             data-expires-ts="<?= (int) $expiresTs ?>"
             data-expired-label="<?= e(t('payment.expired_badge')) ?>"
             data-expired-note="<?= e(t('payment.expired_note')) ?>">
          <div class="payment-deadline-meta">
            <span><?= e(t('payment.valid_until')) ?>: <strong><?= e($expiresFormatted) ?></strong></span>
          </div>
          <div class="payment-deadline-timer">
            <?php if ($isExpired): ?>
              <span class="badge badge-failed" data-countdown-display><?= e(t('payment.expired_badge')) ?></span>
            <?php else: ?>
              <span class="payment-timer-label"><?= e(t('payment.time_remaining')) ?>:</span>
              <strong class="payment-timer-value" data-countdown-display>--:--</strong>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="payment-active-body" data-payment-active-body<?= $isExpired ? ' hidden' : '' ?>>
        <?php if ($method === 'Bank Transfer'): ?>
          <dl class="payment-detail-list">
            <div><dt><?= e(t('payment.bank_name')) ?></dt><dd>BCA</dd></div>
            <div><dt><?= e(t('payment.va_number')) ?></dt><dd><strong><?= e(mock_va_number((string) $paymentOrder['order_number'])) ?></strong></dd></div>
            <div><dt><?= e(t('payment.account_number')) ?></dt><dd><?= e(mock_bank_account_number()) ?></dd></div>
            <div><dt><?= e(t('payment.account_name')) ?></dt><dd>PT Fashionia Indonesia</dd></div>
            <div><dt><?= e(t('payment.amount')) ?></dt><dd><strong><?= format_rupiah($paymentOrder['total_amount']) ?></strong></dd></div>
          </dl>
          <p class="field-note"><?= e(t('payment.mock_note_bank')) ?></p>
        <?php else: ?>
          <div class="payment-qr" data-qr-payload="<?= e(mock_qr_payload($paymentOrder)) ?>" aria-label="<?= e(t('payment.qr_label')) ?>"></div>
          <p class="field-note"><strong><?= e(t('payment.amount')) ?>:</strong> <?= format_rupiah($paymentOrder['total_amount']) ?></p>
          <p class="field-note"><?= e(t('payment.mock_note_qr')) ?></p>
        <?php endif; ?>
        <p class="field-note payment-admin-note"><?= e(t('payment.awaiting_admin')) ?></p>
      </div>

      <p class="payment-expired-msg" data-payment-expired-msg<?= $isExpired ? '' : ' hidden' ?>><?= e(t('payment.expired_note')) ?></p>
    <?php endif; ?>
  </div>
<?php endif; ?>
