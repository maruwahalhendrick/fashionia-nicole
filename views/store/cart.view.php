<?php
$pageTitle = 'Keranjang Belanja';
require APP_ROOT . '/views/layouts/store_header.php';
$items = $data['items'] ?? [];
?>

<h1 style="margin-bottom:16px;">Keranjang Belanja</h1>

<?php if (empty($items)): ?>
  <div class="card" style="text-align:center;padding:36px;">
    <p style="margin-bottom:14px;">Keranjang Anda masih kosong.</p>
    <a class="btn" href="index.php">Mulai Belanja</a>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table style="width:100%;border-collapse:collapse;">
        <thead>
          <tr>
            <th>Produk</th>
            <th>Harga</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= e($item['product_name']) ?></td>
              <td><?= format_rupiah($item['price']) ?></td>
              <td>
                <form action="update_cart.php" method="POST" style="display:flex;gap:6px;align-items:center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                  <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= (int) $item['stock'] ?>" style="width:72px;padding:6px;">
                  <button type="submit" class="btn btn-secondary">Update</button>
                </form>
              </td>
              <td><?= format_rupiah($item['line_total']) ?></td>
              <td>
                <form action="remove_from_cart.php" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                  <button type="submit" class="btn btn-danger" data-confirm="Hapus produk ini dari keranjang?">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <p class="price" style="font-size:20px;">Total: <?= format_rupiah($data['subtotal'] ?? 0) ?></p>
      <div style="display:flex;gap:10px;">
        <a class="btn btn-secondary" href="index.php">Lanjut Belanja</a>
        <a class="btn" href="checkout.php">Proceed to Checkout</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
