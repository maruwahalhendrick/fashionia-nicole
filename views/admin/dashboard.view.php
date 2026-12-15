<?php
$pageTitle = 'Overview';
$activeMenu = 'overview';
$stats = $data['stats'] ?? [];
ob_start();
?>
<div class="kpi-grid">
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;">Total Penjualan</p>
    <h2><?= format_rupiah($stats['total_sales'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;">Estimasi Laba</p>
    <h2><?= format_rupiah($stats['total_profit'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;">Total Pesanan</p>
    <h2><?= (int) ($stats['total_orders'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;">Stok Menipis / Habis</p>
    <h2><?= (int) ($stats['low_stock_count'] ?? 0) ?> / <?= (int) ($stats['out_of_stock_count'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;">Total Customer</p>
    <h2><?= (int) ($stats['total_customers'] ?? 0) ?></h2>
  </div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;">Pesanan Terbaru</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Nomor Order</th>
          <th>Customer</th>
          <th>Total</th>
          <th>Pembayaran</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['recent_orders'] ?? []) as $order): ?>
          <tr>
            <td><?= e($order['order_number']) ?></td>
            <td><?= e($order['full_name']) ?></td>
            <td><?= format_rupiah($order['total_amount']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e($order['payment_status'] ?? 'Pending') ?></span></td>
            <td><span class="badge badge-<?= strtolower(e($order['order_status'])) ?>"><?= e($order['order_status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;">Produk Perlu Restock</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Produk</th>
          <th>Stok</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['low_stock_products'] ?? []) as $prod): ?>
          <tr>
            <td><?= e($prod['product_name']) ?></td>
            <td><span class="badge <?= (int) $prod['stock'] === 0 ? 'badge-out' : 'badge-low' ?>"><?= (int) $prod['stock'] ?></span></td>
            <td><a class="btn" href="inventory.php">Kelola Stok</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
