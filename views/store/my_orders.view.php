<?php
$pageTitle = 'Pesanan Saya';
require APP_ROOT . '/views/layouts/store_header.php';
$orders = $data['orders'] ?? [];
?>

<h1 style="margin-bottom:16px;">Riwayat Pesanan Saya</h1>

<?php if (empty($orders)): ?>
  <div class="card" style="text-align:center;padding:36px;">
    <p style="margin-bottom:14px;">Anda belum memiliki pesanan.</p>
    <a class="btn" href="index.php">Mulai Belanja</a>
  </div>
<?php else: ?>
  <?php foreach ($orders as $order): ?>
    <div class="card" style="margin-bottom:16px;">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;border-bottom:1px solid var(--border);padding-bottom:12px;margin-bottom:12px;">
        <div>
          <strong><?= e($order['order_number']) ?></strong>
          <div style="font-size:13px;color:var(--text-muted);"><?= e($order['created_at']) ?></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span class="badge badge-<?= strtolower(e($order['order_status'])) ?>"><?= e($order['order_status']) ?></span>
          <span class="badge badge-<?= strtolower(e($order['payment_status'])) ?>"><?= e($order['payment_method']) ?>: <?= e($order['payment_status']) ?></span>
        </div>
      </div>

      <?php foreach ($order['items'] as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:6px 0;">
          <span><?= e($item['product_name']) ?> &times; <?= (int) $item['quantity'] ?></span>
          <span><?= format_rupiah($item['price']) ?></span>
        </div>
      <?php endforeach; ?>

      <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <strong class="price">Total: <?= format_rupiah($order['total_amount']) ?></strong>
        <a class="btn" href="track_order.php?order=<?= urlencode((string) $order['order_number']) ?>">Lacak Pesanan</a>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
