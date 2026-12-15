<?php
$pageTitle = 'Pesanan Berhasil';
require APP_ROOT . '/views/layouts/store_header.php';
$order = $data['order'] ?? null;
?>

<div class="card" style="max-width:600px;margin:0 auto;text-align:center;padding:32px;">
  <?php if (!$order): ?>
    <h2>Pesanan tidak ditemukan</h2>
    <p style="margin-top:16px;"><a class="btn" href="my_orders.php">Lihat Pesanan Saya</a></p>
  <?php else: ?>
    <h1 style="color:var(--brand-primary);margin-bottom:10px;">Pesanan Berhasil Dibuat!</h1>
    <p style="margin-bottom:16px;">Nomor Pesanan: <strong><?= e($order['order_number']) ?></strong></p>
    <p style="margin-bottom:8px;">Total: <strong><?= format_rupiah($order['total_amount']) ?></strong></p>
    <p style="margin-bottom:20px;">Metode Pembayaran: <strong><?= e($order['payment_method'] ?? 'COD') ?></strong> (<?= e($order['payment_status'] ?? 'Pending') ?>)</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <a class="btn" href="track_order.php?order=<?= urlencode((string) $order['order_number']) ?>">Lacak Pesanan</a>
      <a class="btn btn-secondary" href="my_orders.php">Lihat Riwayat Pesanan</a>
    </div>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
