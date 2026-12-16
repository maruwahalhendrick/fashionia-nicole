<?php
$pageTitle = 'Beranda';
require APP_ROOT . '/views/layouts/store_header.php';
$activeCategory = (int) ($data['filters']['category'] ?? 0);
$search = (string) ($data['filters']['search'] ?? '');
?>

<section class="card store-hero">
  <div>
    <p class="eyebrow">GAYA PILIHAN, SETIAP HARI</p>
    <h1>Temukan gaya yang terasa seperti kamu.</h1>
    <p>Koleksi fashion pilihan untuk menemani aktivitas dan momen spesialmu.</p>
    <a class="btn" href="#koleksi">Jelajahi koleksi <span aria-hidden="true">→</span></a>
  </div>
  <div class="store-hero-mark"><img src="img/logo-fashionia.svg" alt=""></div>
</section>

<section class="category-list" aria-label="Kategori produk">
  <a class="btn <?= $activeCategory === 0 ? '' : 'btn-secondary' ?>" href="index.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>">Semua Produk</a>
  <?php foreach (($data['categories'] ?? []) as $cat): ?>
    <?php $cid = (int) $cat['category_id']; ?>
    <a class="btn <?= $activeCategory === $cid ? '' : 'btn-secondary' ?>"
       href="index.php?category=<?= $cid ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>">
      <?= e($cat['category_name']) ?>
    </a>
  <?php endforeach; ?>
</section>

<?php if ($search !== ''): ?>
  <p class="search-summary">Menampilkan hasil pencarian untuk <strong>"<?= e($search) ?>"</strong> — <a href="index.php">Reset</a></p>
<?php endif; ?>

<?php if (empty($data['products'])): ?>
  <div class="card" style="text-align:center;padding:40px;">
    <p style="margin-bottom:14px;">Produk tidak ditemukan.</p>
    <a class="btn" href="index.php">Lihat Semua Produk</a>
  </div>
<?php else: ?>
  <div class="section-heading" id="koleksi"><div><p class="eyebrow">PILIHAN UNTUKMU</p><h2>Koleksi Fashionia</h2></div><span><?= count($data['products']) ?> produk</span></div>
  <div class="product-grid">
    <?php foreach ($data['products'] as $product): ?>
      <article class="card product-card">
        <a href="product_details.php?id=<?= (int) $product['product_id'] ?>" style="text-decoration:none;color:inherit;">
          <?php if (!empty($product['image'])): ?>
            <img src="img/<?= e($product['image']) ?>" alt="<?= e($product['product_name']) ?>">
          <?php endif; ?>
          <h3 style="margin-bottom:6px;"><?= e($product['product_name']) ?></h3>
          <p style="font-size:13px;color:var(--text-muted);margin-bottom:8px;"><?= e($product['description'] ?? '') ?></p>
          <p class="price"><?= format_rupiah($product['price']) ?></p>
          <?php if ((int) $product['stock'] <= 0): ?>
            <span class="badge badge-out" style="margin-top:6px;">Stok Habis</span>
          <?php elseif ((int) $product['stock'] <= 5): ?>
            <span class="badge badge-low" style="margin-top:6px;">Stok Menipis (<?= (int) $product['stock'] ?>)</span>
          <?php endif; ?>
        </a>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/views/layouts/store_footer.php'; ?>
