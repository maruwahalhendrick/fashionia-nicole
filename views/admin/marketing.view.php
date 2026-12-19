<?php
$pageTitle = t('admin.nav.marketing');
$activeMenu = 'marketing';
$isId = function_exists('current_lang') && current_lang() === 'id';
$formOld = is_array($data['form_old'] ?? null) ? $data['form_old'] : [];
$formErrors = is_array($data['form_errors'] ?? null) ? $data['form_errors'] : [];

$pOld = is_array($formOld['promotion'] ?? null) ? $formOld['promotion'] : [];
$pErr = is_array($formErrors['promotion'] ?? null) ? $formErrors['promotion'] : [];
$vOld = is_array($formOld['voucher'] ?? null) ? $formOld['voucher'] : [];
$vErr = is_array($formErrors['voucher'] ?? null) ? $formErrors['voucher'] : [];

$promotions = $data['promotions'] ?? [];
$vouchers = $data['vouchers'] ?? [];
ob_start();
?>
<nav class="marketing-tabs" aria-label="<?= e(t('admin.marketing.tabs_aria')) ?>">
  <a href="#promosi" class="active" data-marketing-tab="promosi"><?= e(t('admin.marketing.promotions')) ?> (<?= count($promotions) ?>)</a>
  <a href="#voucher" data-marketing-tab="voucher"><?= e(t('admin.marketing.vouchers')) ?> (<?= count($vouchers) ?>)</a>
</nav>

<section id="promosi" data-marketing-panel>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.create_promotion')) ?></h3>
  <form method="POST" action="marketing.php" id="promotion-form" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div>
        <label for="promo-name"><?= e(t('admin.marketing.promotion_name')) ?></label>
        <input id="promo-name" type="text" name="promotion_name" value="<?= e((string) ($pOld['promotion_name'] ?? '')) ?>"
               class="<?= isset($pErr['promotion_name']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($pErr['promotion_name']) ? 'is-error' : '' ?>" data-p-fb="promotion_name"><?= e((string) ($pErr['promotion_name'] ?? '')) ?></small>
      </div>
      <div>
        <label for="promo-scope"><?= e(t('admin.marketing.promotion_scope')) ?></label>
        <select id="promo-scope" name="product_id">
          <option value=""><?= e(t('admin.marketing.scope_all')) ?></option>
          <?php foreach (($data['products'] ?? []) as $prod): ?>
            <option value="<?= (int) $prod['product_id'] ?>" <?= (string) ($pOld['product_id'] ?? '') === (string) $prod['product_id'] ? 'selected' : '' ?>><?= e($prod['product_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="promo-type"><?= e(t('admin.marketing.discount_type')) ?></label>
        <select id="promo-type" name="discount_type" required>
          <option value="percentage" <?= ($pOld['discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' ?>><?= e(t('discount.percentage')) ?></option>
          <option value="fixed" <?= ($pOld['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>><?= e(t('discount.fixed')) ?></option>
        </select>
      </div>
      <div>
        <label for="promo-value"><?= e(t('admin.marketing.discount_value')) ?></label>
        <input id="promo-value" type="text" inputmode="numeric" name="discount_value"
               value="<?= e((string) ($pOld['discount_value'] ?? '')) ?>"
               placeholder="<?= ($pOld['discount_type'] ?? 'percentage') === 'fixed' ? '50.000' : '15' ?>"
               class="<?= isset($pErr['discount_value']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($pErr['discount_value']) ? 'is-error' : '' ?>" data-p-fb="discount_value"><?= e((string) ($pErr['discount_value'] ?? '')) ?></small>
      </div>
      <div>
        <label for="promo-start"><?= e(t('common.start')) ?></label>
        <input id="promo-start" type="date" name="start_date" value="<?= e((string) ($pOld['start_date'] ?? '')) ?>"
               class="<?= isset($pErr['start_date']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($pErr['start_date']) ? 'is-error' : '' ?>" data-p-fb="start_date"><?= e((string) ($pErr['start_date'] ?? '')) ?></small>
      </div>
      <div>
        <label for="promo-end"><?= e(t('common.end')) ?></label>
        <input id="promo-end" type="date" name="end_date" value="<?= e((string) ($pOld['end_date'] ?? '')) ?>"
               class="<?= isset($pErr['end_date']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($pErr['end_date']) ? 'is-error' : '' ?>" data-p-fb="end_date"><?= e((string) ($pErr['end_date'] ?? '')) ?></small>
      </div>
    </div>
    <div style="margin-top:10px;">
      <label for="promo-desc"><?= e(t('common.description')) ?></label>
      <textarea id="promo-desc" name="description" rows="2"><?= e((string) ($pOld['description'] ?? '')) ?></textarea>
    </div>
    <button type="submit" name="add_promotion" value="1" class="btn" style="margin-top:12px;"><?= e(t('admin.marketing.save_promotion')) ?></button>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.promotion_list')) ?></h3>
  <?php if (empty($promotions)): ?>
    <div class="empty-state"><p><?= e($isId ? 'Belum ada promosi yang dibuat.' : 'No promotions created yet.') ?></p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table>
        <thead><tr><th><?= e(t('admin.marketing.col_name')) ?></th><th><?= e(t('admin.marketing.col_scope')) ?></th><th><?= e(t('admin.marketing.col_discount')) ?></th><th><?= e(t('admin.marketing.col_period')) ?></th><th><?= e(t('admin.marketing.col_status')) ?></th><th><?= e(t('admin.products.col_action')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($promotions as $promo): ?>
            <?php $isPromoActive = strtolower((string) ($promo['status'] ?? 'active')) === 'active'; ?>
            <tr>
              <td><strong><?= e($promo['promotion_name']) ?></strong></td>
              <td><?= !empty($promo['product_name']) ? e($promo['product_name']) : e(t('admin.marketing.scope_all')) ?></td>
              <td><?= $promo['discount_type'] === 'percentage' ? e((string) $promo['discount_value']) . '%' : format_rupiah($promo['discount_value']) ?></td>
              <td><?= e($promo['start_date']) ?> <?= e(t('common.date_to')) ?> <?= e($promo['end_date']) ?></td>
              <td><span class="badge badge-<?= strtolower(e($promo['status'] ?? 'active')) ?>"><?= e(status_label((string) ($promo['status'] ?? 'active'))) ?></span></td>
              <td class="action-cell">
                <form method="POST" action="marketing.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_promotion">
                  <input type="hidden" name="promotion_id" value="<?= (int) $promo['promotion_id'] ?>">
                  <button type="submit" class="btn btn-secondary btn-xs"><?= e($isPromoActive ? ($isId ? 'Nonaktifkan' : 'Deactivate') : ($isId ? 'Aktifkan' : 'Activate')) ?></button>
                </form>
                <form method="POST" action="marketing.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_promotion">
                  <input type="hidden" name="promotion_id" value="<?= (int) $promo['promotion_id'] ?>">
                  <button type="submit" class="btn btn-danger btn-xs" data-confirm="<?= e($isId ? 'Hapus promosi ini?' : 'Delete this promotion?') ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
</section>

<section id="voucher" data-marketing-panel hidden>
<div class="card" id="vouchers">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.create_voucher')) ?></h3>
  <form method="POST" action="marketing.php" id="voucher-form" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div>
        <label for="voucher-code"><?= e(t('admin.marketing.voucher_code')) ?></label>
        <input id="voucher-code" type="text" name="voucher_code" placeholder="WELCOME10"
               value="<?= e((string) ($vOld['voucher_code'] ?? '')) ?>"
               class="<?= isset($vErr['voucher_code']) ? 'input-invalid' : '' ?>" style="text-transform:uppercase;" required>
        <small class="field-feedback <?= isset($vErr['voucher_code']) ? 'is-error' : '' ?>" data-v-fb="voucher_code"><?= e((string) ($vErr['voucher_code'] ?? ($isId ? 'Otomatis huruf kapital tanpa spasi.' : 'Auto-uppercase without spaces.'))) ?></small>
      </div>
      <div>
        <label for="voucher-type"><?= e(t('admin.marketing.discount_type')) ?></label>
        <select id="voucher-type" name="discount_type" required>
          <option value="percentage" <?= ($vOld['discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' ?>><?= e(t('discount.percentage')) ?></option>
          <option value="fixed" <?= ($vOld['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>><?= e(t('discount.fixed')) ?></option>
        </select>
      </div>
      <div>
        <label for="voucher-value"><?= e(t('admin.marketing.discount_value')) ?></label>
        <input id="voucher-value" type="text" inputmode="numeric" name="discount_value"
               value="<?= e((string) ($vOld['discount_value'] ?? '')) ?>"
               placeholder="<?= ($vOld['discount_type'] ?? 'percentage') === 'fixed' ? '25.000' : '10' ?>"
               class="<?= isset($vErr['discount_value']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($vErr['discount_value']) ? 'is-error' : '' ?>" data-v-fb="discount_value"><?= e((string) ($vErr['discount_value'] ?? '')) ?></small>
      </div>
      <div>
        <label for="voucher-min"><?= e(t('admin.marketing.min_purchase')) ?></label>
        <input id="voucher-min" type="text" inputmode="numeric" name="minimum_purchase"
               value="<?= e((string) ($vOld['minimum_purchase'] ?? '0')) ?>">
        <small class="field-feedback" data-v-fb="minimum_purchase"></small>
      </div>
      <div>
        <label for="voucher-limit"><?= e(t('admin.marketing.usage_limit')) ?></label>
        <input id="voucher-limit" type="number" name="usage_limit" min="1"
               value="<?= e((string) ($vOld['usage_limit'] ?? '')) ?>"
               placeholder="<?= e(t('admin.marketing.usage_limit_placeholder')) ?>">
      </div>
      <div>
        <label for="voucher-start"><?= e(t('common.start')) ?></label>
        <input id="voucher-start" type="date" name="start_date" value="<?= e((string) ($vOld['start_date'] ?? '')) ?>"
               class="<?= isset($vErr['start_date']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($vErr['start_date']) ? 'is-error' : '' ?>" data-v-fb="start_date"><?= e((string) ($vErr['start_date'] ?? '')) ?></small>
      </div>
      <div>
        <label for="voucher-end"><?= e(t('common.end')) ?></label>
        <input id="voucher-end" type="date" name="end_date" value="<?= e((string) ($vOld['end_date'] ?? '')) ?>"
               class="<?= isset($vErr['end_date']) ? 'input-invalid' : '' ?>" required>
        <small class="field-feedback <?= isset($vErr['end_date']) ? 'is-error' : '' ?>" data-v-fb="end_date"><?= e((string) ($vErr['end_date'] ?? '')) ?></small>
      </div>
    </div>
    <div style="margin-top:10px;">
      <label for="voucher-desc"><?= e(t('common.description')) ?></label>
      <textarea id="voucher-desc" name="description" rows="2"><?= e((string) ($vOld['description'] ?? '')) ?></textarea>
    </div>
    <button type="submit" name="add_voucher" value="1" class="btn" style="margin-top:12px;"><?= e(t('admin.marketing.save_voucher')) ?></button>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.marketing.voucher_list')) ?></h3>
  <?php if (empty($vouchers)): ?>
    <div class="empty-state"><p><?= e($isId ? 'Belum ada voucher yang dibuat.' : 'No vouchers created yet.') ?></p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table>
        <thead><tr><th><?= e(t('admin.marketing.col_code')) ?></th><th><?= e(t('admin.marketing.col_discount')) ?></th><th><?= e(t('admin.marketing.col_min_purchase')) ?></th><th><?= e(t('admin.marketing.col_period')) ?></th><th><?= e(t('admin.marketing.col_status')) ?></th><th><?= e(t('admin.products.col_action')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($vouchers as $v): ?>
            <?php $isVoucherActive = strtolower((string) ($v['status'] ?? 'active')) === 'active'; ?>
            <tr>
              <td><strong><?= e($v['voucher_code']) ?></strong></td>
              <td><?= $v['discount_type'] === 'percentage' ? e((string) $v['discount_value']) . '%' : format_rupiah($v['discount_value']) ?></td>
              <td><?= format_rupiah($v['minimum_purchase']) ?></td>
              <td><?= e($v['start_date']) ?> <?= e(t('common.date_to')) ?> <?= e($v['end_date']) ?></td>
              <td><span class="badge badge-<?= strtolower(e($v['status'] ?? 'active')) ?>"><?= e(status_label((string) ($v['status'] ?? 'active'))) ?></span></td>
              <td class="action-cell">
                <form method="POST" action="marketing.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_voucher">
                  <input type="hidden" name="voucher_id" value="<?= (int) $v['voucher_id'] ?>">
                  <button type="submit" class="btn btn-secondary btn-xs"><?= e($isVoucherActive ? ($isId ? 'Nonaktifkan' : 'Deactivate') : ($isId ? 'Aktifkan' : 'Activate')) ?></button>
                </form>
                <form method="POST" action="marketing.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_voucher">
                  <input type="hidden" name="voucher_id" value="<?= (int) $v['voucher_id'] ?>">
                  <button type="submit" class="btn btn-danger btn-xs" data-confirm="<?= e($isId ? 'Hapus voucher ini?' : 'Delete this voucher?') ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
</section>

<script>
(function () {
  var isId = <?= $isId ? 'true' : 'false' ?>;
  var fmtDot = function (digits) {
    return String(digits || '').replace(/\D+/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };
  var parseNum = function (val) {
    var clean = String(val || '').trim().replace(/\./g, '').replace(',', '.');
    return clean === '' ? NaN : Number(clean);
  };

  // Ensure #voucher or #vouchers opens the Voucher tab
  if (window.location.hash === '#voucher' || window.location.hash === '#vouchers') {
    var vTab = document.querySelector('[data-marketing-tab="voucher"]');
    if (vTab) vTab.click();
  }

  var setFb = function (form, attr, key, input, msg, isErr) {
    var el = form ? form.querySelector('[' + attr + '="' + key + '"]') : null;
    if (el) {
      el.textContent = msg || '';
      el.classList.toggle('is-error', Boolean(isErr));
    }
    if (input) input.classList.toggle('input-invalid', Boolean(isErr));
  };

  // --- Promotion live validation ---
  var pForm = document.getElementById('promotion-form');
  if (pForm) {
    var pName = document.getElementById('promo-name');
    var pType = document.getElementById('promo-type');
    var pVal = document.getElementById('promo-value');
    var pStart = document.getElementById('promo-start');
    var pEnd = document.getElementById('promo-end');

    var validatePromo = function (checkAll) {
      var bad = null;
      if (checkAll && !String(pName.value || '').trim()) {
        setFb(pForm, 'data-p-fb', 'promotion_name', pName, isId ? 'Nama promosi wajib diisi.' : 'Promotion name is required.', true);
        bad = bad || pName;
      } else if (String(pName.value || '').trim()) {
        setFb(pForm, 'data-p-fb', 'promotion_name', pName, '', false);
      }

      var type = pType.value;
      var num = parseNum(pVal.value);
      if (String(pVal.value || '').trim() !== '' || checkAll) {
        if (isNaN(num) || num <= 0) {
          setFb(pForm, 'data-p-fb', 'discount_value', pVal, isId ? 'Nilai diskon harus lebih dari 0.' : 'Discount must be > 0.', true);
          bad = bad || pVal;
        } else if (type === 'percentage' && num > 100) {
          setFb(pForm, 'data-p-fb', 'discount_value', pVal, isId ? 'Diskon persentase maksimal 100%.' : 'Percentage max is 100%.', true);
          bad = bad || pVal;
        } else {
          setFb(pForm, 'data-p-fb', 'discount_value', pVal, '', false);
        }
      }

      if (pStart.value && pEnd.value && pEnd.value < pStart.value) {
        setFb(pForm, 'data-p-fb', 'end_date', pEnd, isId ? 'Tanggal selesai tidak boleh sebelum tanggal mulai.' : 'End date must be on or after start date.', true);
        bad = bad || pEnd;
      } else if (checkAll && !pEnd.value) {
        setFb(pForm, 'data-p-fb', 'end_date', pEnd, isId ? 'Tanggal selesai wajib diisi.' : 'End date is required.', true);
        bad = bad || pEnd;
      } else {
        setFb(pForm, 'data-p-fb', 'end_date', pEnd, '', false);
      }
      if (checkAll && !pStart.value) {
        setFb(pForm, 'data-p-fb', 'start_date', pStart, isId ? 'Tanggal mulai wajib diisi.' : 'Start date is required.', true);
        bad = bad || pStart;
      } else if (pStart.value) {
        setFb(pForm, 'data-p-fb', 'start_date', pStart, '', false);
      }
      return bad;
    };

    pVal.addEventListener('input', function () {
      if (pType.value === 'fixed') pVal.value = fmtDot(pVal.value);
      validatePromo(false);
    });
    pType.addEventListener('change', function () {
      pVal.placeholder = pType.value === 'fixed' ? '50.000' : '15';
      if (pType.value === 'fixed') pVal.value = fmtDot(pVal.value);
      validatePromo(false);
    });
    [pName, pStart, pEnd].forEach(function (el) { el.addEventListener('input', function () { validatePromo(false); }); });
    pForm.addEventListener('submit', function (ev) {
      var bad = validatePromo(true);
      if (bad) { ev.preventDefault(); bad.focus(); }
    });
  }

  // --- Voucher live validation ---
  var vForm = document.getElementById('voucher-form');
  if (vForm) {
    var vCode = document.getElementById('voucher-code');
    var vType = document.getElementById('voucher-type');
    var vVal = document.getElementById('voucher-value');
    var vMin = document.getElementById('voucher-min');
    var vStart = document.getElementById('voucher-start');
    var vEnd = document.getElementById('voucher-end');

    var validateVoucher = function (checkAll) {
      var bad = null;
      var code = String(vCode.value || '').toUpperCase().replace(/\s+/g, '');
      if (vCode.value !== code) vCode.value = code;
      if ((code !== '' || checkAll) && !/^[A-Z0-9_-]{3,50}$/.test(code)) {
        setFb(vForm, 'data-v-fb', 'voucher_code', vCode, isId ? 'Minimal 3 karakter (A-Z, 0-9, _, -).' : 'Min 3 chars (A-Z, 0-9, _, -).', true);
        bad = bad || vCode;
      } else if (code !== '') {
        setFb(vForm, 'data-v-fb', 'voucher_code', vCode, isId ? 'Kode siap dipakai.' : 'Valid code format.', false);
      }

      var type = vType.value;
      var num = parseNum(vVal.value);
      if (String(vVal.value || '').trim() !== '' || checkAll) {
        if (isNaN(num) || num <= 0) {
          setFb(vForm, 'data-v-fb', 'discount_value', vVal, isId ? 'Nilai diskon harus lebih dari 0.' : 'Discount must be > 0.', true);
          bad = bad || vVal;
        } else if (type === 'percentage' && num > 100) {
          setFb(vForm, 'data-v-fb', 'discount_value', vVal, isId ? 'Diskon persentase maksimal 100%.' : 'Percentage max is 100%.', true);
          bad = bad || vVal;
        } else {
          setFb(vForm, 'data-v-fb', 'discount_value', vVal, '', false);
        }
      }

      if (vStart.value && vEnd.value && vEnd.value < vStart.value) {
        setFb(vForm, 'data-v-fb', 'end_date', vEnd, isId ? 'Tanggal selesai tidak boleh sebelum tanggal mulai.' : 'End date must be on or after start date.', true);
        bad = bad || vEnd;
      } else if (checkAll && !vEnd.value) {
        setFb(vForm, 'data-v-fb', 'end_date', vEnd, isId ? 'Tanggal selesai wajib diisi.' : 'End date is required.', true);
        bad = bad || vEnd;
      } else {
        setFb(vForm, 'data-v-fb', 'end_date', vEnd, '', false);
      }
      if (checkAll && !vStart.value) {
        setFb(vForm, 'data-v-fb', 'start_date', vStart, isId ? 'Tanggal mulai wajib diisi.' : 'Start date is required.', true);
        bad = bad || vStart;
      } else if (vStart.value) {
        setFb(vForm, 'data-v-fb', 'start_date', vStart, '', false);
      }
      return bad;
    };

    vCode.addEventListener('input', function () { validateVoucher(false); });
    vVal.addEventListener('input', function () {
      if (vType.value === 'fixed') vVal.value = fmtDot(vVal.value);
      validateVoucher(false);
    });
    vMin.addEventListener('input', function () {
      if (vMin.value !== '') vMin.value = fmtDot(vMin.value);
    });
    vType.addEventListener('change', function () {
      vVal.placeholder = vType.value === 'fixed' ? '25.000' : '10';
      if (vType.value === 'fixed') vVal.value = fmtDot(vVal.value);
      validateVoucher(false);
    });
    [vStart, vEnd].forEach(function (el) { el.addEventListener('input', function () { validateVoucher(false); }); });
    vForm.addEventListener('submit', function (ev) {
      var bad = validateVoucher(true);
      if (bad) { ev.preventDefault(); bad.focus(); }
    });
  }
})();
</script>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
