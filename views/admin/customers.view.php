<?php
$pageTitle = t('admin.nav.customers');
$activeMenu = 'customers';
$searchAction = 'customers.php';
$searchPlaceholder = t('admin.customers.search_placeholder');
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.customers.heading')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('admin.customers.col_name')) ?></th>
          <th><?= e(t('admin.customers.col_email')) ?></th>
          <th><?= e(t('admin.customers.col_phone')) ?></th>
          <th><?= e(t('admin.customers.col_total_orders')) ?></th>
          <th><?= e(t('admin.customers.col_total_spent')) ?></th>
          <th><?= e(t('admin.customers.col_registered')) ?></th>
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
