<?php
$pageTitle = t('admin.nav.sales_profit');
$activeMenu = 'sales_profit';
$summary = $data['summary'] ?? [];
$startDate = (string) ($data['filters']['start_date'] ?? '');
$endDate = (string) ($data['filters']['end_date'] ?? '');
ob_start();
?>
<div class="card">
  <div class="period-presets" aria-label="<?= e(t('admin.sales.preset_all')) ?>">
    <button type="button" class="btn btn-secondary" data-period="7"><?= e(t('admin.sales.preset_7')) ?></button>
    <button type="button" class="btn btn-secondary" data-period="30"><?= e(t('admin.sales.preset_30')) ?></button>
    <button type="button" class="btn btn-secondary" data-period="all"><?= e(t('admin.sales.preset_all')) ?></button>
  </div>
  <form method="GET" action="sales_profit.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div>
      <label><?= e(t('admin.sales.date_from')) ?></label>
      <input type="date" name="start_date" value="<?= e($startDate) ?>">
    </div>
    <div>
      <label><?= e(t('admin.sales.date_to')) ?></label>
      <input type="date" name="end_date" value="<?= e($endDate) ?>">
    </div>
    <button type="submit" class="btn"><?= e(t('admin.sales.apply_filter')) ?></button>
    <a class="btn btn-secondary" href="sales_profit.php"><?= e(t('common.reset')) ?></a>
    <button type="button" class="btn btn-secondary" data-print><?= e(t('admin.sales.print')) ?></button>
  </form>
</div>

<div class="kpi-grid">
  <div class="card"><p><?= e(t('admin.sales.total_orders')) ?></p><h2><?= (int) ($summary['total_orders'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.sales.total_sales')) ?></p><h2><?= format_rupiah($summary['total_revenue'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.sales.total_cogs')) ?></p><h2><?= format_rupiah($summary['total_cogs'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.sales.total_profit')) ?> (<?= e((string) ($summary['margin_percent'] ?? 0)) ?>%)</p><h2><?= format_rupiah($summary['total_profit'] ?? 0) ?></h2></div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.sales.report')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('admin.sales.col_date')) ?></th>
          <th><?= e(t('admin.sales.col_order')) ?></th>
          <th><?= e(t('admin.sales.col_customer')) ?></th>
          <th><?= e(t('admin.sales.col_payment')) ?></th>
          <th><?= e(t('admin.sales.col_revenue')) ?></th>
          <th><?= e(t('admin.sales.col_cogs')) ?></th>
          <th><?= e(t('admin.sales.col_profit')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data['rows'])): ?>
          <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);"><?= e(t('admin.orders.empty')) ?></td></tr>
        <?php else: ?>
          <?php foreach (($data['rows'] ?? []) as $row): ?>
            <tr>
              <td><?= e($row['created_at']) ?></td>
              <td><?= e($row['order_number']) ?></td>
              <td><?= e($row['customer_name']) ?></td>
              <td><span class="badge badge-<?= strtolower(e($row['payment_status'])) ?>"><?= e(status_label((string) $row['payment_status'])) ?></span></td>
              <td><?= format_rupiah($row['revenue']) ?></td>
              <td><?= format_rupiah($row['cogs']) ?></td>
              <td><strong><?= format_rupiah($row['profit']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
