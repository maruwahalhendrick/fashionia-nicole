<?php
$pageTitle = 'Delivery';
$activeMenu = 'delivery';
$searchAction = 'logistics.php';
$searchPlaceholder = 'Cari order / penerima / kota...';
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;">Pengiriman & Logistik</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Nomor Order</th>
          <th>Penerima</th>
          <th>Telepon</th>
          <th>Alamat Pengiriman</th>
          <th>Tanggal</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['deliveries'] ?? []) as $d): ?>
          <tr>
            <td><?= e($d['order_number']) ?></td>
            <td><?= e($d['recipient_name'] ?? $d['full_name']) ?></td>
            <td><?= e($d['phone'] ?? '-') ?></td>
            <td><?= e(($d['full_address'] ?? '') . ', ' . ($d['city'] ?? '')) ?></td>
            <td><?= e($d['created_at']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($d['order_status'])) ?>"><?= e($d['order_status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
