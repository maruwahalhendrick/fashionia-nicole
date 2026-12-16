<?php
$activeCategory = (int) ($data['filters']['category'] ?? 0);
$search = (string) ($data['filters']['search'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Store Preview — Fashionia</title>
  <link rel="stylesheet" href="../assets/css/store.css">
</head>
<body>
<div class="preview-toolbar">
  <span><strong>Mode Pratinjau Admin</strong><small>Uji katalog seperti yang dilihat customer.</small></span>
  <div><div class="preview-switch" role="group" aria-label="Ukuran pratinjau"><button type="button" class="active" data-preview-width="desktop">Desktop</button><button type="button" data-preview-width="mobile">Mobile</button></div><a class="btn" href="dashboard.php">Kembali ke Admin</a></div>
</div>

<div class="preview-canvas" data-preview-canvas>
<header class="store-header">
  <div class="store-nav">
    <a class="store-brand" href="store_preview.php"><img src="../img/logo-fashionia.svg" alt="Fashionia"></a>
    <form class="store-search" action="store_preview.php" method="GET">
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="Uji pencarian produk...">
      <button type="submit">Cari</button>
    </form>
  </div>
</header>

<main class="container">
  <section style="margin-bottom:20px;display:flex;flex-wrap:wrap;gap:10px;">
    <a class="btn <?= $activeCategory === 0 ? '' : 'btn-secondary' ?>" href="store_preview.php">Semua Produk</a>
    <?php foreach (($data['categories'] ?? []) as $cat): ?>
      <?php $cid = (int) $cat['category_id']; ?>
      <a class="btn <?= $activeCategory === $cid ? '' : 'btn-secondary' ?>" href="store_preview.php?category=<?= $cid ?>">
        <?= e($cat['category_name']) ?>
      </a>
    <?php endforeach; ?>
  </section>

  <div class="product-grid">
    <?php foreach (($data['products'] ?? []) as $product): ?>
      <article class="card product-card">
        <?php if (!empty($product['image'])): ?>
          <img src="../img/<?= e($product['image']) ?>" alt="<?= e($product['product_name']) ?>">
        <?php endif; ?>
        <h3 style="margin-bottom:6px;"><?= e($product['product_name']) ?></h3>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:8px;"><?= e($product['description'] ?? '') ?></p>
        <p class="price"><?= format_rupiah($product['price']) ?></p>
        <p style="font-size:12px;color:var(--text-muted);margin-top:6px;">Stok: <?= (int) $product['stock'] ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</main>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>
