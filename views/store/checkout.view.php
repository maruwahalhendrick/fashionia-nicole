<?php
$pageTitle = t('checkout.title');
require APP_ROOT . '/views/layouts/store_header.php';
$items = $data['items'] ?? [];
$errors = $data['checkout_errors'] ?? [];
$old = $data['checkout_old'] ?? [];
$oldValue = static fn (string $key, string $default = ''): string => (string) ($old[$key] ?? $default);
$paymentMethods = $data['payment_methods'] ?? ['COD', 'Bank Transfer', 'E-Wallet'];
$selectedPayment = $oldValue('payment_method', 'COD');
$shippingOptions = $data['shipping_options'] ?? shipping_options();
$selectedShipping = $oldValue('shipping_method', 'pickup');
if (!isset($shippingOptions[$selectedShipping])) {
    $selectedShipping = 'pickup';
}
?>

<h1 style="margin-bottom:16px;"><?= e(t('checkout.heading')) ?></h1>

<?php if (empty($items)): ?>
  <div class="card">
    <p style="margin-bottom:12px;"><?= e(t('checkout.empty')) ?></p>
    <a class="btn" href="index.php"><?= e(t('checkout.back_catalog')) ?></a>
  </div>
<?php else: ?>
  <div class="checkout-layout">
    <form class="card checkout-form" action="place_order.php" method="POST" data-checkout-form data-subtotal="<?= e((string) ($data['subtotal'] ?? 0)) ?>">
      <?= csrf_field() ?>
      <?php foreach (($data['selected_ids'] ?? []) as $selectedId): ?>
        <input type="hidden" name="cart_item_ids[]" value="<?= (int) $selectedId ?>">
      <?php endforeach; ?>
      <h2 style="margin-bottom:14px;"><?= e(t('checkout.shipping_heading')) ?></h2>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error checkout-errors" role="alert">
          <strong><?= e(t('checkout.error_heading')) ?></strong>
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= e((string) $error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div>
        <label for="recipient_name"><?= e(t('checkout.recipient')) ?></label>
        <input id="recipient_name" type="text" name="recipient_name" value="<?= e($oldValue('recipient_name')) ?>" required class="<?= isset($errors['recipient_name']) ? 'input-error' : '' ?>">
        <?php if (isset($errors['recipient_name'])): ?><p class="field-error"><?= e((string) $errors['recipient_name']) ?></p><?php endif; ?>
      </div>
      <div>
        <label for="phone"><?= e(t('checkout.phone')) ?></label>
        <input id="phone" type="tel" name="phone" value="<?= e($oldValue('phone')) ?>" required placeholder="<?= e(t('checkout.phone_hint')) ?>" class="<?= isset($errors['phone']) ? 'input-error' : '' ?>">
        <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e((string) $errors['phone']) ?></p><?php endif; ?>
      </div>
      <div>
        <label for="full_address"><?= e(t('checkout.address')) ?></label>
        <textarea id="full_address" name="full_address" rows="3" required class="<?= isset($errors['full_address']) ? 'input-error' : '' ?>"><?= e($oldValue('full_address')) ?></textarea>
        <?php if (isset($errors['full_address'])): ?><p class="field-error"><?= e((string) $errors['full_address']) ?></p><?php endif; ?>
      </div>
      <div>
        <label for="city"><?= e(t('checkout.city')) ?></label>
        <input id="city" type="text" name="city" value="<?= e($oldValue('city')) ?>" required class="<?= isset($errors['city']) ? 'input-error' : '' ?>">
        <?php if (isset($errors['city'])): ?><p class="field-error"><?= e((string) $errors['city']) ?></p><?php endif; ?>
      </div>

      <fieldset class="checkout-fieldset">
        <legend><?= e(t('shipping.heading')) ?></legend>
        <div class="shipping-options">
          <?php $sIdx = 0; foreach ($shippingOptions as $code => $option): ?>
            <div class="payment-option shipping-option">
              <input id="shipping-<?= e((string) $code) ?>" type="radio" name="shipping_method" value="<?= e((string) $code) ?>"
                     data-shipping-cost="<?= e((string) $option['cost']) ?>" <?= $selectedShipping === $code ? 'checked' : '' ?> required>
              <label for="shipping-<?= e((string) $code) ?>" class="shipping-card-label">
                <span class="shipping-card-head">
                  <strong><?= e((string) ($option['courier'] ?? '')) ?></strong>
                  <span class="shipping-card-cost"><?= $option['cost'] > 0 ? format_rupiah((float) $option['cost']) : e(t('shipping.free')) ?></span>
                </span>
                <span class="shipping-card-sub"><?= e(t($option['label_key'])) ?></span>
                <span class="shipping-card-eta"><?= e(t((string) ($option['eta_key'] ?? 'shipping.eta_reg'))) ?></span>
              </label>
            </div>
          <?php $sIdx++; endforeach; ?>
        </div>
        <?php if (isset($errors['shipping_method'])): ?><p class="field-error"><?= e((string) $errors['shipping_method']) ?></p><?php endif; ?>
        <p class="field-note"><?= e(t('shipping.note')) ?></p>
      </fieldset>

      <div>
        <label><?= e(t('checkout.payment_method')) ?> <span class="field-note"><?= e(t('checkout.payment_note')) ?></span></label>
        <div class="payment-options">
          <?php foreach ($paymentMethods as $index => $method): ?>
            <div class="payment-option">
              <input id="payment-<?= (int) $index ?>" type="radio" name="payment_method" value="<?= e($method) ?>" <?= $selectedPayment === $method ? 'checked' : '' ?> required>
              <label for="payment-<?= (int) $index ?>"><span><?= e(payment_method_label((string) $method)) ?></span></label>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (isset($errors['payment_method'])): ?><p class="field-error"><?= e((string) $errors['payment_method']) ?></p><?php endif; ?>
      </div>
      <div class="voucher-section">
        <label for="voucher_code"><?= e(t('checkout.voucher')) ?></label>
        <?php if (!empty($data['active_vouchers'])): ?>
          <div class="voucher-list">
            <?php foreach ($data['active_vouchers'] as $voucher): ?>
              <button type="button" class="voucher-card" data-voucher-code="<?= e($voucher['voucher_code']) ?>" data-voucher-target="voucher_code" data-discount-type="<?= e((string) $voucher['discount_type']) ?>" data-discount-value="<?= e((string) (float) $voucher['discount_value']) ?>" data-min-purchase="<?= e((string) (float) $voucher['minimum_purchase']) ?>">
                <span class="voucher-card-top">
                  <span class="voucher-card-code"><?= e($voucher['voucher_code']) ?></span>
                  <span class="voucher-card-value">
                    <?php if ($voucher['discount_type'] === 'percentage'): ?>
                      <?= e(t('checkout.voucher_percent_off', [':value' => (string) (float) $voucher['discount_value']])) ?>
                    <?php else: ?>
                      <?= e(t('checkout.voucher_fixed_off', [':amount' => format_rupiah((float) $voucher['discount_value'])])) ?>
                    <?php endif; ?>
                  </span>
                </span>
                <span class="voucher-card-min"><?= e(t('checkout.voucher_min', [':amount' => format_rupiah((float) $voucher['minimum_purchase'])])) ?></span>
                <?php if (!empty($voucher['description'])): ?>
                  <span class="voucher-card-desc"><?= e($voucher['description']) ?></span>
                <?php endif; ?>
              </button>
            <?php endforeach; ?>
          </div>
          <p class="field-note"><?= e(t('checkout.voucher_hint')) ?></p>
        <?php endif; ?>
        <input type="text" id="voucher_code" name="voucher_code" value="<?= e($oldValue('voucher_code')) ?>" placeholder="<?= e(t('checkout.voucher_placeholder')) ?>" class="<?= isset($errors['voucher']) ? 'input-error' : '' ?>">
        <?php if (isset($errors['voucher'])): ?><p class="field-error"><?= e((string) $errors['voucher']) ?></p><?php endif; ?>
      </div>
      <button type="submit" class="btn checkout-submit" data-checkout-submit><?= e(t('checkout.place_order', [':total' => format_rupiah($data['subtotal'] ?? 0)])) ?></button>
    </form>

    <div class="card order-summary">
      <h2 style="margin-bottom:14px;"><?= e(t('checkout.summary')) ?></h2>
      <?php foreach ($items as $item): ?>
        <div class="order-item">
          <span class="order-item-info">
            <img class="cart-thumb" src="<?= e(product_image_url($item['image'] ?? '', false)) ?>" alt="<?= e($item['product_name']) ?>">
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
          </span>
          <strong><?= format_rupiah($item['line_total']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="order-summary-line"><span><?= e(t('order_success.subtotal')) ?></span><span><?= format_rupiah($data['subtotal'] ?? 0) ?></span></div>
      <div class="order-summary-line" data-voucher-discount-row hidden><span data-voucher-discount-label><?= e(t('checkout.voucher')) ?></span><span data-voucher-discount-display>-Rp 0</span></div>
      <div class="order-summary-line"><span><?= e(t('shipping.cost')) ?></span><span data-shipping-display><?= format_rupiah($shippingOptions[$selectedShipping]['cost'] ?? 0) ?></span></div>
      <p class="price" style="font-size:20px;margin-top:16px;"><?= e(t('checkout.total')) ?> <span data-total-display><?= format_rupiah($data['subtotal'] ?? 0) ?></span></p>
      <p class="field-note"><?= e(t('shipping.note')) ?></p>
      <p style="margin-top:14px;"><a href="cart.php"><?= e(t('checkout.change_selection')) ?></a></p>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
