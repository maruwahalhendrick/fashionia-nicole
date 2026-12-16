<?php
$pageTitle = 'Sales & Profit';
$activeMenu = 'sales_profit';
$summary = $data['summary'] ?? [];
$startDate = (string) ($data['filters']['start_date'] ?? '');
$endDate = (string) ($data['filters']['end_date'] ?? '');
ob_start();
?>
<div class="card">
  <div class="period-presets" aria-label="Rentang cepat">
    <button type="button" class="btn btn-secondary" data-period="7">7 hari</button>
    <button type="button" class="btn btn-secondary" data-period="30">30 hari</button>
    <button type="button" class="btn btn-secondary" data-period="all">Semua waktu</button>
  </div>
  <form method="GET" action="sales_profit.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div>
      <label>Dari Tanggal</label>
      <input type="date" name="start_date" value="<?= e($startDate) ?>">
    </div>
    <div>
      <label>Sampai Tanggal</label>
      <input type="date" name="end_date" value="<?= e($endDate) ?>">
    </div>
    <button type="submit" class="btn">Terapkan Filter</button>
    <a class="btn btn-secondary" href="sales_profit.php">Reset</a>
    <button type="button" class="btn btn-secondary" data-print> Cetak Laporan</button>
  </form>
</div>

<div class="kpi-grid">
  <div class="card"><p>Total Pesanan</p><h2><?= (int) ($summary['total_orders'] ?? 0) ?></h2></div>
  <div class="card"><p>Total Penjualan</p><h2><?= format_rupiah($summary['total_revenue'] ?? 0) ?></h2></div>
  <div class="card"><p>Total Modal (HPP)</p><h2><?= format_rupiah($summary['total_cogs'] ?? 0) ?></h2></div>
  <div class="card"><p>Total Laba (<?= e((string) ($summary['margin_percent'] ?? 0)) ?>%)</p><h2><?= format_rupiah($summary['total_profit'] ?? 0) ?></h2></div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;">Laporan per Pesanan</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Nomor Order</th>
          <th>Customer</th>
          <th>Pembayaran</th>
          <th>Omzet</th>
          <th>HPP</th>
          <th>Laba</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['rows'] ?? []) as $row): ?>
          <tr>
            <td><?= e($row['created_at']) ?></td>
            <td><?= e($row['order_number']) ?></td>
            <td><?= e($row['customer_name']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($row['payment_status'])) ?>"><?= e($row['payment_status']) ?></span></td>
            <td><?= format_rupiah($row['revenue']) ?></td>
            <td><?= format_rupiah($row['cogs']) ?></td>
            <td><strong><?= format_rupiah($row['profit']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
