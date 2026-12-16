<?php
$pageTitle = 'Orders';
$activeMenu = 'orders';
$filters = $data['filters'] ?? [];
ob_start();
?>
<div class="card order-filter-card">
  <div class="card-heading">
    <div><p class="eyebrow">OPERASIONAL TOKO</p><h2>Daftar Pesanan</h2></div>
    <span class="record-count"><?= count($data['orders'] ?? []) ?> pesanan</span>
  </div>
  <form method="GET" action="orders.php" class="order-filter-form">
    <div>
      <label for="order-search">Cari pesanan</label>
      <input id="order-search" type="search" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Nomor order atau nama customer">
    </div>
    <div>
      <label for="order-status-filter">Status pengiriman</label>
      <select id="order-status-filter" name="status">
        <option value="">Semua status</option>
        <?php foreach (($data['order_statuses'] ?? []) as $status): ?>
          <option value="<?= e($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="payment-status-filter">Status pembayaran</label>
      <select id="payment-status-filter" name="payment_status">
        <option value="">Semua pembayaran</option>
        <?php foreach (($data['payment_statuses'] ?? []) as $status): ?>
          <option value="<?= e($status) ?>" <?= ($filters['payment_status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions"><button type="submit" class="btn">Terapkan</button><a class="btn btn-secondary" href="orders.php">Reset</a></div>
  </form>
</div>

<?php if (empty($data['orders'])): ?>
  <div class="card empty-state"><h3>Pesanan tidak ditemukan</h3><p>Coba ubah kata pencarian atau filter status.</p></div>
<?php else: ?>
  <div class="card order-list-card">
    <div class="table-responsive">
      <table>
        <thead><tr><th>Pesanan</th><th>Customer</th><th>Total & pembayaran</th><th>Status</th><th>Perbarui</th><th>Rincian</th></tr></thead>
        <tbody>
        <?php foreach (($data['orders'] ?? []) as $order): ?>
          <tr>
            <td><strong><?= e($order['order_number']) ?></strong><div class="table-subtext"><?= e($order['created_at']) ?></div></td>
            <td><?= e($order['full_name']) ?><div class="table-subtext"><?= e($order['email']) ?></div></td>
            <td><strong><?= format_rupiah($order['total_amount']) ?></strong><div class="table-subtext"><?= e($order['payment_method'] ?? 'COD') ?></div></td>
            <td><span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e($order['payment_status'] ?? 'Pending') ?></span><div class="order-status-line"><span class="badge badge-<?= strtolower(e($order['order_status'] ?? 'pending')) ?>"><?= e($order['order_status'] ?? 'Pending') ?></span></div></td>
            <td>
              <form method="POST" action="orders.php" class="order-update-form">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                <select name="payment_status" aria-label="Status pembayaran <?= e($order['order_number']) ?>">
                  <?php foreach (($data['payment_statuses'] ?? ['Pending', 'Paid', 'Failed']) as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($order['payment_status'] ?? 'Pending') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="order_status" aria-label="Status pesanan <?= e($order['order_number']) ?>">
                  <?php foreach (($data['order_statuses'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']) as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($order['order_status'] ?? 'Pending') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn">Simpan</button>
              </form>
            </td>
            <td>
              <details class="order-details">
                <summary>Lihat detail</summary>
                <div class="order-details-panel">
                  <h4>Produk dipesan</h4>
                  <?php if (!empty($order['items'])): ?>
                    <ul class="order-item-list">
                      <?php foreach ($order['items'] as $item): ?>
                        <li><span><?= e($item['product_name']) ?> × <?= (int) $item['quantity'] ?><?php if (!empty($item['selected_size'])): ?> · <?= e($item['selected_size']) ?><?php endif; ?><?php if (!empty($item['selected_color'])): ?> · <?= e($item['selected_color']) ?><?php endif; ?></span><strong><?= format_rupiah((float) $item['price'] * (int) $item['quantity']) ?></strong></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <p class="table-subtext">Rincian produk tidak tersedia.</p>
                  <?php endif; ?>
                  <h4>Alamat pengiriman</h4>
                  <p><?= e($order['recipient_name'] ?? $order['full_name']) ?> · <?= e($order['phone'] ?? '-') ?></p>
                  <p><?= e($order['full_address'] ?? '-') ?>, <?= e($order['city'] ?? '-') ?></p>
                  <?php if (!empty($order['voucher_code'])): ?><p class="table-subtext">Voucher <?= e($order['voucher_code']) ?> · Potongan <?= format_rupiah($order['discount_amount'] ?? 0) ?></p><?php endif; ?>
                </div>
              </details>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
