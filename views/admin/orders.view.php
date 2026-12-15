<?php
$pageTitle = 'Orders';
$activeMenu = 'orders';
$searchAction = 'orders.php';
$searchPlaceholder = 'Cari nomor order / customer...';
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;">Daftar Pesanan</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Nomor Order</th>
          <th>Customer</th>
          <th>Total</th>
          <th>Metode</th>
          <th>Status Bayar & Kirim</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['orders'] ?? []) as $order): ?>
          <tr>
            <td>
              <strong><?= e($order['order_number']) ?></strong>
              <div style="font-size:12px;color:var(--text-muted);"><?= e($order['created_at']) ?></div>
            </td>
            <td><?= e($order['full_name']) ?></td>
            <td><?= format_rupiah($order['total_amount']) ?></td>
            <td><?= e($order['payment_method'] ?? 'COD') ?></td>
            <td>
              <form method="POST" action="orders.php" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                <select name="payment_status" style="width:auto;">
                  <?php foreach (($data['payment_statuses'] ?? ['Pending', 'Paid', 'Failed']) as $ps): ?>
                    <option value="<?= e($ps) ?>" <?= ($order['payment_status'] ?? 'Pending') === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="order_status" style="width:auto;">
                  <?php foreach (($data['order_statuses'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']) as $os): ?>
                    <option value="<?= e($os) ?>" <?= ($order['order_status'] ?? 'Pending') === $os ? 'selected' : '' ?>><?= e($os) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn">Update</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
