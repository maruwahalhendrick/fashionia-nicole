<?php
$pageTitle = t('admin.nav.marketing');
$activeMenu = 'marketing';
ob_start();
?>
<nav class="marketing-tabs" aria-label="<?= e(t('admin.marketing.tabs_aria')) ?>">
  <a href="#promosi" class="active" data-marketing-tab="promosi"><?= e(t('admin.marketing.promotions')) ?></a>
  <a href="#voucher" data-marketing-tab="voucher"><?= e(t('admin.marketing.vouchers')) ?></a>
</nav>
<section id="promosi" data-marketing-panel>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.create_promotion')) ?></h3>
  <form method="POST" action="marketing.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div><label><?= e(t('admin.marketing.promotion_name')) ?></label><input type="text" name="promotion_name" required></div>
      <div>
        <label><?= e(t('admin.marketing.promotion_scope')) ?></label>
        <select name="product_id">
          <option value=""><?= e(t('admin.marketing.scope_all')) ?></option>
          <?php foreach (($data['products'] ?? []) as $prod): ?>
            <option value="<?= (int) $prod['product_id'] ?>"><?= e($prod['product_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label><?= e(t('admin.marketing.discount_type')) ?></label>
        <select name="discount_type" required>
          <option value="percentage"><?= e(t('discount.percentage')) ?></option>
          <option value="fixed"><?= e(t('discount.fixed')) ?></option>
        </select>
      </div>
      <div><label><?= e(t('admin.marketing.discount_value')) ?></label><input type="number" name="discount_value" min="1" step="0.01" required></div>
      <div><label><?= e(t('common.start')) ?></label><input type="date" name="start_date" required></div>
      <div><label><?= e(t('common.end')) ?></label><input type="date" name="end_date" required></div>
    </div>
    <div style="margin-top:10px;"><label><?= e(t('common.description')) ?></label><textarea name="description" rows="2"></textarea></div>
    <button type="submit" name="add_promotion" value="1" class="btn" style="margin-top:12px;"><?= e(t('admin.marketing.save_promotion')) ?></button>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.promotion_list')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead><tr><th><?= e(t('admin.marketing.col_name')) ?></th><th><?= e(t('admin.marketing.col_scope')) ?></th><th><?= e(t('admin.marketing.col_discount')) ?></th><th><?= e(t('admin.marketing.col_period')) ?></th><th><?= e(t('admin.marketing.col_status')) ?></th></tr></thead>
      <tbody>
        <?php foreach (($data['promotions'] ?? []) as $promo): ?>
          <tr>
            <td><?= e($promo['promotion_name']) ?></td>
            <td><?= !empty($promo['product_name']) ? e($promo['product_name']) : e(t('admin.marketing.scope_all')) ?></td>
            <td><?= $promo['discount_type'] === 'percentage' ? e((string) $promo['discount_value']) . '%' : format_rupiah($promo['discount_value']) ?></td>
            <td><?= e($promo['start_date']) ?> <?= e(t('common.date_to')) ?> <?= e($promo['end_date']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($promo['status'] ?? 'active')) ?>"><?= e(status_label((string) ($promo['status'] ?? 'active'))) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</section>

<section id="voucher" data-marketing-panel hidden>
<div class="card" id="vouchers">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.create_voucher')) ?></h3>
  <form method="POST" action="marketing.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div><label><?= e(t('admin.marketing.voucher_code')) ?></label><input type="text" name="voucher_code" placeholder="WELCOME10" required></div>
      <div>
        <label><?= e(t('admin.marketing.discount_type')) ?></label>
        <select name="discount_type" required>
          <option value="percentage"><?= e(t('discount.percentage')) ?></option>
          <option value="fixed"><?= e(t('discount.fixed')) ?></option>
        </select>
      </div>
      <div><label><?= e(t('admin.marketing.discount_value')) ?></label><input type="number" name="discount_value" min="1" step="0.01" required></div>
      <div><label><?= e(t('admin.marketing.min_purchase')) ?></label><input type="number" name="minimum_purchase" min="0" value="0"></div>
      <div><label><?= e(t('admin.marketing.usage_limit')) ?></label><input type="number" name="usage_limit" min="1" placeholder="<?= e(t('admin.marketing.usage_limit_placeholder')) ?>"></div>
      <div><label><?= e(t('common.start')) ?></label><input type="date" name="start_date" required></div>
      <div><label><?= e(t('common.end')) ?></label><input type="date" name="end_date" required></div>
    </div>
    <div style="margin-top:10px;"><label><?= e(t('common.description')) ?></label><textarea name="description" rows="2"></textarea></div>
    <button type="submit" name="add_voucher" value="1" class="btn" style="margin-top:12px;"><?= e(t('admin.marketing.save_voucher')) ?></button>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.voucher_list')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead><tr><th><?= e(t('admin.marketing.col_code')) ?></th><th><?= e(t('admin.marketing.col_discount')) ?></th><th><?= e(t('admin.marketing.col_min_purchase')) ?></th><th><?= e(t('admin.marketing.col_period')) ?></th><th><?= e(t('admin.marketing.col_status')) ?></th></tr></thead>
      <tbody>
        <?php foreach (($data['vouchers'] ?? []) as $v): ?>
          <tr>
            <td><strong><?= e($v['voucher_code']) ?></strong></td>
            <td><?= $v['discount_type'] === 'percentage' ? e((string) $v['discount_value']) . '%' : format_rupiah($v['discount_value']) ?></td>
            <td><?= format_rupiah($v['minimum_purchase']) ?></td>
            <td><?= e($v['start_date']) ?> <?= e(t('common.date_to')) ?> <?= e($v['end_date']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($v['status'] ?? 'active')) ?>"><?= e(status_label((string) ($v['status'] ?? 'active'))) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</section>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
