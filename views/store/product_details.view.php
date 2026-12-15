<?php
$product = $data['product'] ?? null;
$pageTitle = $product ? $product['product_name'] : 'Produk Tidak Ditemukan';
require APP_ROOT . '/views/layouts/store_header.php';
?>

<?php if (!$product): ?>
  <div class="card">
    <h2>Produk tidak ditemukan</h2>
    <p style="margin:12px 0;"><a class="btn" href="index.php">Kembali ke Katalog</a></p>
  </div>
<?php else: ?>
  <div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;">
    <div>
      <?php if (!empty($product['image'])): ?>
        <img src="img/<?= e($product['image']) ?>" alt="<?= e($product['product_name']) ?>" style="width:100%;max-height:420px;object-fit:cover;border-radius:10px;">
      <?php endif; ?>
    </div>
    <div>
      <p style="color:var(--text-muted);font-size:13px;"><?= e($product['category_name'] ?? '') ?></p>
      <h1 style="margin:6px 0;"><?= e($product['product_name']) ?></h1>
      <p class="price" style="font-size:22px;margin:10px 0;"><?= format_rupiah($product['price']) ?></p>
      <p style="margin-bottom:14px;"><?= e($product['description'] ?? '') ?></p>
      <p style="margin-bottom:16px;">Stok tersedia: <strong><?= (int) $product['stock'] ?></strong></p>

      <?php if ((int) $product['stock'] > 0): ?>
        <form action="add_to_cart.php" method="POST" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
          <input type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>" required style="width:90px;padding:10px;border:1px solid var(--border);border-radius:6px;">
          <button type="submit" class="btn">Tambah ke Keranjang</button>
        </form>
      <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled>Stok Habis</button>
      <?php endif; ?>

      <p style="margin-top:20px;"><a href="index.php">&larr; Kembali Belanja</a></p>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
