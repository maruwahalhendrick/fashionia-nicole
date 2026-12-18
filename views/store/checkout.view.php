<?php
$pageTitle = t('checkout.title');
require APP_ROOT . '/views/layouts/store_header.php';
$items = $data['items'] ?? [];
?>

<h1 style="margin-bottom:16px;"><?= e(t('checkout.heading')) ?></h1>

<?php if (empty($items)): ?>
  <div class="card">
    <p style="margin-bottom:12px;"><?= e(t('checkout.empty')) ?></p>
    <a class="btn" href="index.php"><?= e(t('checkout.back_catalog')) ?></a>
  </div>
<?php else: ?>
  <div class="checkout-layout">
    <form class="card checkout-form" action="place_order.php" method="POST">
      <?= csrf_field() ?>
      <?php foreach (($data['selected_ids'] ?? []) as $selectedId): ?>
        <input type="hidden" name="cart_item_ids[]" value="<?= (int) $selectedId ?>">
      <?php endforeach; ?>
      <h2 style="margin-bottom:14px;"><?= e(t('checkout.shipping_heading')) ?></h2>
      <div>
        <label><?= e(t('checkout.recipient')) ?></label>
        <input type="text" name="recipient_name" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <div>
        <label><?= e(t('checkout.phone')) ?></label>
        <input type="tel" name="phone" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <div>
        <label><?= e(t('checkout.address')) ?></label>
        <textarea name="full_address" rows="3" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;"></textarea>
      </div>
      <div>
        <label><?= e(t('checkout.city')) ?></label>
        <input type="text" name="city" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <div>
        <label><?= e(t('checkout.payment_method')) ?> <span class="field-note"><?= e(t('checkout.payment_note')) ?></span></label>
        <div class="payment-options">
          <?php foreach (($data['payment_methods'] ?? ['COD', 'Bank Transfer', 'E-Wallet']) as $index => $method): ?>
            <div class="payment-option">
              <input id="payment-<?= (int) $index ?>" type="radio" name="payment_method" value="<?= e($method) ?>" <?= $index === 0 ? 'checked' : '' ?> required>
              <label for="payment-<?= (int) $index ?>"><span><?= e(payment_method_label((string) $method)) ?></span></label>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="voucher-section">
        <label for="voucher_code"><?= e(t('checkout.voucher')) ?></label>
        <?php if (!empty($data['active_vouchers'])): ?>
          <div class="voucher-list">
            <?php foreach ($data['active_vouchers'] as $voucher): ?>
              <button type="button" class="voucher-card" data-voucher-code="<?= e($voucher['voucher_code']) ?>" data-voucher-target="voucher_code">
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
        <input type="text" id="voucher_code" name="voucher_code" placeholder="<?= e(t('checkout.voucher_placeholder')) ?>" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <button type="submit" class="btn checkout-submit"><?= e(t('checkout.place_order', [':total' => format_rupiah($data['subtotal'] ?? 0)])) ?></button>
    </form>

    <div class="card order-summary">
      <h2 style="margin-bottom:14px;"><?= e(t('checkout.summary')) ?></h2>
      <?php foreach ($items as $item): ?>
        <div class="order-item">
          <span class="order-item-info">
            <?php if (!empty($item['image'])): ?>
              <img class="cart-thumb" src="img/<?= e($item['image']) ?>" alt="<?= e($item['product_name']) ?>">
            <?php endif; ?>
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
      <p class="price" style="font-size:20px;margin-top:16px;"><?= e(t('checkout.total')) ?> <?= format_rupiah($data['subtotal'] ?? 0) ?></p>
      <p style="margin-top:14px;"><a href="cart.php"><?= e(t('checkout.change_selection')) ?></a></p>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
