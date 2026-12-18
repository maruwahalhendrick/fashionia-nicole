<?php
$pageTitle = t('cart.title');
require APP_ROOT . '/views/layouts/store_header.php';
$items = $data['items'] ?? [];
?>

<h1 style="margin-bottom:16px;"><?= e(t('cart.heading')) ?></h1>

<?php if (empty($items)): ?>
  <div class="card" style="text-align:center;padding:36px;">
    <p style="margin-bottom:14px;"><?= e(t('cart.empty')) ?></p>
    <a class="btn" href="index.php"><?= e(t('cart.start')) ?></a>
  </div>
<?php else: ?>
  <form id="checkout_form" action="checkout.php" method="POST">
    <?= csrf_field() ?>
  </form>
  <div class="card">
    <div class="table-responsive">
      <table class="cart-table" style="width:100%;border-collapse:collapse;">
        <thead>
          <tr>
            <th class="cart-select-cell">
              <input type="checkbox" data-cart-select-all checked aria-label="<?= e(t('cart.select_all')) ?>">
            </th>
            <th><?= e(t('common.product')) ?></th>
            <th><?= e(t('catalog.price')) ?></th>
            <th><?= e(t('cart.quantity')) ?></th>
            <th><?= e(t('cart.subtotal')) ?></th>
            <th><?= e(t('common.action')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td class="cart-select-cell">
                <input type="checkbox" name="cart_item_ids[]" value="<?= (int) $item['cart_item_id'] ?>" form="checkout_form" checked
                       data-cart-select data-line-total="<?= e((string) $item['line_total']) ?>"
                       aria-label="<?= e(t('cart.select_item', [':product' => $item['product_name']])) ?>">
              </td>
              <td>
                <div class="cart-product">
                  <?php if (!empty($item['image'])): ?>
                    <img class="cart-thumb" src="img/<?= e($item['image']) ?>" alt="<?= e($item['product_name']) ?>">
                  <?php endif; ?>
                  <div>
                    <?= e($item['product_name']) ?>
                    <?php if (!empty($item['selected_size']) || !empty($item['selected_color'])): ?>
                      <div class="cart-variant">
                        <?php if (!empty($item['selected_size'])): ?><?= e(t('catalog.size')) ?>: <?= e($item['selected_size']) ?><?php endif; ?>
                        <?php if (!empty($item['selected_size']) && !empty($item['selected_color'])): ?> · <?php endif; ?>
                        <?php if (!empty($item['selected_color'])): ?><?= e(t('catalog.color')) ?>: <?= e($item['selected_color']) ?><?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td data-label="<?= e(t('catalog.price')) ?>">
                <?php if (!empty($item['has_discount'])): ?>
                  <span class="price-original"><?= format_rupiah($item['original_price']) ?></span>
                  <span class="price-sale"><?= format_rupiah($item['price']) ?></span>
                <?php else: ?>
                  <?= format_rupiah($item['price']) ?>
                <?php endif; ?>
              </td>
              <td>
                <form action="update_cart.php" method="POST" style="display:flex;gap:6px;align-items:center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                  <span class="qty-stepper">
                    <button type="button" class="qty-step" data-qty-step="-1" aria-label="<?= e(t('cart.decrease')) ?>">−</button>
                    <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= (int) $item['stock'] ?>" data-qty-input>
                    <button type="button" class="qty-step" data-qty-step="1" aria-label="<?= e(t('cart.increase')) ?>">+</button>
                  </span>
                  <button type="submit" class="btn btn-secondary"><?= e(t('cart.update')) ?></button>
                </form>
              </td>
              <td data-label="<?= e(t('cart.subtotal')) ?>"><?= format_rupiah($item['line_total']) ?></td>
              <td>
                <form action="remove_from_cart.php" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                  <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('cart.remove_confirm')) ?>"><?= e(t('cart.remove')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <p class="price" style="font-size:20px;"><?= e(t('cart.total')) ?> <?= format_rupiah($data['subtotal'] ?? 0) ?></p>
        <p class="field-note"><?= e(t('cart.selected_total')) ?> <strong data-cart-selected-total>Rp 0</strong></p>
      </div>
      <div style="display:flex;gap:10px;">
        <a class="btn btn-secondary" href="index.php"><?= e(t('cart.continue')) ?></a>
        <button type="submit" form="checkout_form" class="btn" data-cart-checkout><?= e(t('cart.checkout_selected')) ?></button>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
