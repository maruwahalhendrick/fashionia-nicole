<?php
$pageTitle = 'Checkout';
require APP_ROOT . '/views/layouts/store_header.php';
$items = $data['items'] ?? [];
?>

<h1 style="margin-bottom:16px;">Checkout</h1>

<?php if (empty($items)): ?>
  <div class="card">
    <p style="margin-bottom:12px;">Keranjang Anda kosong.</p>
    <a class="btn" href="index.php">Kembali ke Katalog</a>
  </div>
<?php else: ?>
  <div class="checkout-layout">
    <form class="card checkout-form" action="place_order.php" method="POST">
      <?= csrf_field() ?>
      <h2 style="margin-bottom:14px;">Informasi Pengiriman & Pembayaran</h2>
      <div>
        <label>Nama Penerima</label>
        <input type="text" name="recipient_name" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <div>
        <label>No. Telepon</label>
        <input type="tel" name="phone" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <div>
        <label>Alamat Lengkap</label>
        <textarea name="full_address" rows="3" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;"></textarea>
      </div>
      <div>
        <label>Kota</label>
        <input type="text" name="city" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <div>
        <label>Metode Pembayaran <span class="field-note">Simulasi untuk demo tugas akhir</span></label>
        <div class="payment-options">
          <?php foreach (($data['payment_methods'] ?? ['COD', 'Bank Transfer', 'E-Wallet']) as $index => $method): ?>
            <div class="payment-option">
              <input id="payment-<?= (int) $index ?>" type="radio" name="payment_method" value="<?= e($method) ?>" <?= $index === 0 ? 'checked' : '' ?> required>
              <label for="payment-<?= (int) $index ?>"><span><?= e($method) ?></span></label>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div>
        <label>Kode Voucher (Opsional)</label>
        <input type="text" name="voucher_code" placeholder="Contoh: WELCOME10" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;">
      </div>
      <button type="submit" class="btn checkout-submit">Buat Pesanan · <?= format_rupiah($data['subtotal'] ?? 0) ?></button>
    </form>

    <div class="card order-summary">
      <h2 style="margin-bottom:14px;">Ringkasan Pesanan</h2>
      <?php foreach ($items as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);">
          <span><?= e($item['product_name']) ?> &times; <?= (int) $item['quantity'] ?></span>
          <strong><?= format_rupiah($item['line_total']) ?></strong>
        </div>
      <?php endforeach; ?>
      <p class="price" style="font-size:20px;margin-top:16px;">Total: <?= format_rupiah($data['subtotal'] ?? 0) ?></p>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
