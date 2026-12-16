<?php
$pageTitle = 'Products';
$activeMenu = 'products';
$searchAction = 'products.php';
$searchPlaceholder = 'Cari nama produk...';
$editing = $data['editing_product'] ?? null;
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= $editing ? 'Edit Produk' : 'Tambah Produk Baru' ?></h3>
  <form method="POST" action="products.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <?php if ($editing): ?>
      <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
    <?php endif; ?>
    <div class="form-grid">
      <div>
        <label>Nama Produk</label>
        <input type="text" name="product_name" value="<?= e($editing['product_name'] ?? '') ?>" required>
      </div>
      <div>
        <label>Kategori</label>
        <select name="category_id" required>
          <?php foreach (($data['categories'] ?? []) as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $editing && (int) $editing['category_id'] === (int) $cat['category_id'] ? 'selected' : '' ?>>
              <?= e($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Harga Jual (Rp)</label>
        <input type="number" name="price" min="0" step="100" value="<?= e((string) ($editing['price'] ?? '')) ?>" required>
      </div>
      <div>
        <label>Harga Modal / HPP (Rp)</label>
        <input type="number" name="cost_price" min="0" step="100" value="<?= e((string) ($editing['cost_price'] ?? '0')) ?>">
      </div>
      <div>
        <label>Stok</label>
        <input type="number" name="stock" min="0" value="<?= e((string) ($editing['stock'] ?? '0')) ?>" required>
      </div>
      <div>
        <label>Gambar Produk</label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input>
        <img class="image-preview" data-image-preview src="<?= !empty($editing['image']) ? '../img/' . e($editing['image']) : '' ?>" alt="Pratinjau gambar produk" <?= empty($editing['image']) ? 'hidden' : '' ?>>
      </div>
    </div>
    <div style="margin-top:12px;">
      <label>Deskripsi</label>
      <textarea name="description" rows="2"><?= e($editing['description'] ?? '') ?></textarea>
    </div>
    <div style="margin-top:14px;display:flex;gap:10px;">
      <button type="submit" class="btn"><?= $editing ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
      <?php if ($editing): ?>
        <a class="btn btn-secondary" href="products.php">Batal</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;">Daftar Produk</h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Produk</th>
          <th>Kategori</th>
          <th>Harga Jual</th>
          <th>Stok</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['products'] ?? []) as $prod): ?>
          <tr>
            <td><?= e($prod['product_name']) ?></td>
            <td><?= e($prod['category_name'] ?? '-') ?></td>
            <td><?= format_rupiah($prod['price']) ?></td>
            <td><?= (int) $prod['stock'] ?></td>
          <td class="action-cell">
              <a class="btn btn-secondary" href="products.php?edit=<?= (int) $prod['product_id'] ?>">Edit</a>
              <form method="POST" action="products.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                <button type="submit" class="btn btn-danger" data-confirm="Hapus produk ini?">Hapus</button>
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
