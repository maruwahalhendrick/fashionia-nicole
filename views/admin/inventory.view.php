<?php
$pageTitle = t('admin.nav.inventory');
$activeMenu = 'inventory';
$searchAction = 'inventory.php';
$searchPlaceholder = t('admin.products.name') . '...';
$summary = $data['summary'] ?? [];
$currentFilter = (string) ($data['filters']['filter'] ?? 'all');
ob_start();
?>
<div class="kpi-grid">
  <div class="card"><p><?= e(t('admin.inventory.total_sku')) ?></p><h2><?= (int) ($summary['total_sku'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.inventory.low')) ?></p><h2><?= (int) ($summary['low_stock'] ?? 0) ?></h2></div>
  <div class="card"><p><?= e(t('admin.inventory.out')) ?></p><h2><?= (int) ($summary['out_of_stock'] ?? 0) ?></h2></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
  <a class="btn <?= $currentFilter === 'all' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=all"><?= e(t('common.all')) ?></a>
  <a class="btn <?= $currentFilter === 'low' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=low"><?= e(t('admin.inventory.filter_low')) ?></a>
  <a class="btn <?= $currentFilter === 'out' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=out"><?= e(t('admin.inventory.filter_out')) ?></a>
</div>

<div class="card">
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('admin.inventory.col_product')) ?></th>
          <th><?= e(t('admin.inventory.col_category')) ?></th>
          <th><?= e(t('admin.inventory.col_current_stock')) ?></th>
          <th><?= e(t('admin.inventory.col_update_stock')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['products'] ?? []) as $prod): ?>
          <tr>
            <td><?= e($prod['product_name']) ?></td>
            <td><?= e($prod['category_name'] ? category_label((string) $prod['category_name']) : '-') ?></td>
            <td><?= (int) $prod['stock'] ?></td>
            <td>
              <?php if (!empty($prod['has_variants'])): ?>
                <a class="btn btn-secondary" href="products.php?edit=<?= (int) $prod['product_id'] ?>"><?= e(t('admin.inventory.edit_variants')) ?></a>
              <?php else: ?>
                <form method="POST" action="update_stock.php" style="display:flex;gap:8px;max-width:220px;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                  <input type="number" name="stock" min="0" value="<?= (int) $prod['stock'] ?>" required>
                  <button type="submit" class="btn"><?= e(t('common.save')) ?></button>
                </form>
              <?php endif; ?>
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
