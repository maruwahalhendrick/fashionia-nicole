<?php
$pageTitle = t('admin.nav.delivery');
$activeMenu = 'delivery';
$searchAction = 'logistics.php';
$searchPlaceholder = t('admin.delivery.search_placeholder');
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.delivery.heading')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('admin.delivery.col_order')) ?></th>
          <th><?= e(t('admin.delivery.col_recipient')) ?></th>
          <th><?= e(t('admin.delivery.col_phone')) ?></th>
          <th><?= e(t('admin.delivery.col_address')) ?></th>
          <th><?= e(t('admin.delivery.col_date')) ?></th>
          <th><?= e(t('admin.delivery.col_status')) ?></th>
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
            <td><span class="badge badge-<?= strtolower(e($d['order_status'])) ?>"><?= e(status_label((string) $d['order_status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
