<?php
$pageTitle = 'Inventory';
$activeMenu = 'inventory';
$searchAction = 'inventory.php';
$searchPlaceholder = 'Cari produk...';
$summary = $data['summary'] ?? [];
$currentFilter = (string) ($data['filters']['filter'] ?? 'all');
ob_start();
?>
<div class="kpi-grid">
  <div class="card"><p>Total SKU</p><h2><?= (int) ($summary['total_sku'] ?? 0) ?></h2></div>
  <div class="card"><p>Stok Menipis (1–5)</p><h2><?= (int) ($summary['low_stock'] ?? 0) ?></h2></div>
  <div class="card"><p>Stok Habis (0)</p><h2><?= (int) ($summary['out_of_stock'] ?? 0) ?></h2></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
  <a class="btn <?= $currentFilter === 'all' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=all">Semua</a>
  <a class="btn <?= $currentFilter === 'low' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=low">Stok Menipis</a>
  <a class="btn <?= $currentFilter === 'out' ? '' : 'btn-secondary' ?>" href="inventory.php?filter=out">Stok Habis</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Produk</th>
          <th>Kategori</th>
          <th>Stok Saat Ini</th>
          <th>Update Stok</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['products'] ?? []) as $prod): ?>
          <tr>
            <td><?= e($prod['product_name']) ?></td>
            <td><?= e($prod['category_name'] ?? '-') ?></td>
            <td><?= (int) $prod['stock'] ?></td>
            <td>
              <form method="POST" action="update_stock.php" style="display:flex;gap:8px;max-width:220px;">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                <input type="number" name="stock" min="0" value="<?= (int) $prod['stock'] ?>" required>
                <button type="submit" class="btn">Simpan</button>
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
