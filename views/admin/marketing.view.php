<?php
$pageTitle = 'Marketing';
$activeMenu = 'marketing';
ob_start();
?>
<nav class="marketing-tabs" aria-label="Modul marketing">
  <a href="#promosi" class="active" data-marketing-tab="promosi">Promosi</a>
  <a href="#voucher" data-marketing-tab="voucher">Voucher</a>
</nav>
<section id="promosi" data-marketing-panel>
<div class="card">
  <h3 style="margin-bottom:12px;">Buat Promosi Baru</h3>
  <form method="POST" action="marketing.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div><label>Nama Promosi</label><input type="text" name="promotion_name" required></div>
      <div>
        <label>Tipe Diskon</label>
        <select name="discount_type" required>
          <option value="percentage">Percentage (%)</option>
          <option value="fixed">Fixed (Rp)</option>
        </select>
      </div>
      <div><label>Nilai Diskon</label><input type="number" name="discount_value" min="1" step="0.01" required></div>
      <div><label>Mulai</label><input type="date" name="start_date" required></div>
      <div><label>Berakhir</label><input type="date" name="end_date" required></div>
    </div>
    <div style="margin-top:10px;"><label>Deskripsi</label><textarea name="description" rows="2"></textarea></div>
    <button type="submit" name="add_promotion" value="1" class="btn" style="margin-top:12px;">Simpan Promosi</button>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;">Daftar Promosi</h3>
  <div class="table-responsive">
    <table>
      <thead><tr><th>Nama</th><th>Diskon</th><th>Periode</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach (($data['promotions'] ?? []) as $promo): ?>
          <tr>
            <td><?= e($promo['promotion_name']) ?></td>
            <td><?= $promo['discount_type'] === 'percentage' ? e((string) $promo['discount_value']) . '%' : format_rupiah($promo['discount_value']) ?></td>
            <td><?= e($promo['start_date']) ?> s/d <?= e($promo['end_date']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($promo['status'] ?? 'active')) ?>"><?= e($promo['status'] ?? 'active') ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</section>

<section id="voucher" data-marketing-panel hidden>
<div class="card" id="vouchers">
  <h3 style="margin-bottom:12px;">Buat Voucher Baru</h3>
  <form method="POST" action="marketing.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div><label>Kode Voucher</label><input type="text" name="voucher_code" placeholder="WELCOME10" required></div>
      <div>
        <label>Tipe Diskon</label>
        <select name="discount_type" required>
          <option value="percentage">Percentage (%)</option>
          <option value="fixed">Fixed (Rp)</option>
        </select>
      </div>
      <div><label>Nilai Diskon</label><input type="number" name="discount_value" min="1" step="0.01" required></div>
      <div><label>Minimum Belanja (Rp)</label><input type="number" name="minimum_purchase" min="0" value="0"></div>
      <div><label>Batas Pemakaian</label><input type="number" name="usage_limit" min="1" placeholder="Kosongkan jika unlimited"></div>
      <div><label>Mulai</label><input type="date" name="start_date" required></div>
      <div><label>Berakhir</label><input type="date" name="end_date" required></div>
    </div>
    <div style="margin-top:10px;"><label>Deskripsi</label><textarea name="description" rows="2"></textarea></div>
    <button type="submit" name="add_voucher" value="1" class="btn" style="margin-top:12px;">Simpan Voucher</button>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;">Daftar Voucher</h3>
  <div class="table-responsive">
    <table>
      <thead><tr><th>Kode</th><th>Diskon</th><th>Min. Belanja</th><th>Periode</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach (($data['vouchers'] ?? []) as $v): ?>
          <tr>
            <td><strong><?= e($v['voucher_code']) ?></strong></td>
            <td><?= $v['discount_type'] === 'percentage' ? e((string) $v['discount_value']) . '%' : format_rupiah($v['discount_value']) ?></td>
            <td><?= format_rupiah($v['minimum_purchase']) ?></td>
            <td><?= e($v['start_date']) ?> s/d <?= e($v['end_date']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($v['status'] ?? 'active')) ?>"><?= e($v['status'] ?? 'active') ?></span></td>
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
