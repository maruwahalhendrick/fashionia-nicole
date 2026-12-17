<?php
$pageTitle = t('admin.nav.overview');
$activeMenu = 'overview';
$stats = $data['stats'] ?? [];
ob_start();
?>
<div class="kpi-grid">
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;"><?= e(t('dashboard.total_sales')) ?></p>
    <h2><?= format_rupiah($stats['total_sales'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;"><?= e(t('dashboard.estimated_profit')) ?></p>
    <h2><?= format_rupiah($stats['total_profit'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;"><?= e(t('dashboard.total_orders')) ?></p>
    <h2><?= (int) ($stats['total_orders'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;"><?= e(t('dashboard.low_out')) ?></p>
    <h2><?= (int) ($stats['low_stock_count'] ?? 0) ?> / <?= (int) ($stats['out_of_stock_count'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p style="color:var(--text-muted);font-size:13px;"><?= e(t('dashboard.total_customers')) ?></p>
    <h2><?= (int) ($stats['total_customers'] ?? 0) ?></h2>
  </div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('dashboard.recent_orders')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('dashboard.order_number')) ?></th>
          <th><?= e(t('dashboard.customer')) ?></th>
          <th><?= e(t('common.total')) ?></th>
          <th><?= e(t('dashboard.payment')) ?></th>
          <th><?= e(t('dashboard.status')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['recent_orders'] ?? []) as $order): ?>
          <tr>
            <td><?= e($order['order_number']) ?></td>
            <td><?= e($order['full_name']) ?></td>
            <td><?= format_rupiah($order['total_amount']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e(status_label((string) ($order['payment_status'] ?? 'Pending'))) ?></span></td>
            <td><span class="badge badge-<?= strtolower(e($order['order_status'])) ?>"><?= e(status_label((string) $order['order_status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('dashboard.restock')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('dashboard.product')) ?></th>
          <th><?= e(t('dashboard.stock')) ?></th>
          <th><?= e(t('dashboard.action')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['low_stock_products'] ?? []) as $prod): ?>
          <tr>
            <td><?= e($prod['product_name']) ?></td>
            <td><span class="badge <?= (int) $prod['stock'] === 0 ? 'badge-out' : 'badge-low' ?>"><?= (int) $prod['stock'] ?></span></td>
            <td><a class="btn" href="inventory.php"><?= e(t('dashboard.manage_stock')) ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
