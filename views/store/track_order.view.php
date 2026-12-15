<?php
$pageTitle = 'Lacak Pesanan';
require APP_ROOT . '/views/layouts/store_header.php';
$order = $data['order'] ?? null;
$queryOrder = (string) ($data['query_order'] ?? '');
$steps = $data['steps'] ?? ['Pending', 'Processing', 'Shipped', 'Delivered'];
?>

<div class="card" style="max-width:720px;margin:0 auto;">
  <h1 style="margin-bottom:12px;">Lacak Pesanan</h1>
  <form method="GET" action="track_order.php" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
    <input type="text" name="order" value="<?= e($queryOrder) ?>" placeholder="Masukkan nomor order (cth: FASH...)" required style="flex:1;min-width:220px;padding:10px;border:1px solid var(--border);border-radius:6px;">
    <button type="submit" class="btn">Lacak</button>
  </form>

  <?php if ($queryOrder !== '' && !$order): ?>
    <div class="alert alert-error">Pesanan dengan nomor <strong><?= e($queryOrder) ?></strong> tidak ditemukan.</div>
  <?php elseif ($order): ?>
    <?php $currentIndex = array_search($order['order_status'], $steps, true); ?>
    <p><strong>Nomor Pesanan:</strong> <?= e($order['order_number']) ?></p>
    <p><strong>Status Pesanan:</strong> <span class="badge badge-<?= strtolower(e($order['order_status'])) ?>"><?= e($order['order_status']) ?></span></p>
    <p><strong>Pembayaran:</strong> <?= e($order['payment_method'] ?? 'COD') ?> (<span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e($order['payment_status'] ?? 'Pending') ?></span>)</p>
    <p style="margin-bottom:16px;"><strong>Total:</strong> <?= format_rupiah($order['total_amount']) ?></p>

    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:20px 0;">
      <?php foreach ($steps as $idx => $step): ?>
        <?php $done = ($currentIndex !== false && $idx <= $currentIndex); ?>
        <div style="padding:10px;text-align:center;border-radius:6px;background:<?= $done ? 'var(--brand-primary)' : '#e5e7eb' ?>;color:<?= $done ? '#fff' : 'var(--text-muted)' ?>;font-size:13px;font-weight:600;">
          <?= e($step) ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <p style="margin-top:16px;"><a href="my_orders.php">&larr; Kembali ke Pesanan Saya</a></p>
</div>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
