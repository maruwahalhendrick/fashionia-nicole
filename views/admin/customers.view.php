<?php
$pageTitle = 'Customers';
$activeMenu = 'customers';
$searchAction = 'customers.php';
$searchPlaceholder = 'Cari nama / email / telepon...';
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;">Daftar Customer Terdaftar</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>Email</th>
          <th>Telepon</th>
          <th>Total Order</th>
          <th>Total Belanja</th>
          <th>Terdaftar</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['customers'] ?? []) as $cust): ?>
          <tr>
            <td><strong><?= e($cust['full_name']) ?></strong></td>
            <td><?= e($cust['email']) ?></td>
            <td><?= e($cust['phone'] ?? '-') ?></td>
            <td><?= (int) $cust['total_orders'] ?></td>
            <td><?= format_rupiah($cust['total_spent']) ?></td>
            <td><?= e($cust['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
