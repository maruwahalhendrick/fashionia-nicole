<?php
$pageTitle = t('admin.nav.products');
$activeMenu = 'products';
$searchAction = '';
$searchPlaceholder = t('admin.products.name') . '...';
$editing = $data['editing_product'] ?? null;
$formKey = (string) ($data['form_key'] ?? ($editing ? 'edit:' . (int) $editing['product_id'] : 'create'));
$formOld = is_array($data['form_old'] ?? null) ? $data['form_old'] : null;
$formErrors = is_array($data['form_errors'] ?? null) ? $data['form_errors'] : [];
$formJustSaved = !empty($data['form_just_saved']);
$isId = function_exists('current_lang') && current_lang() === 'id';

$oldName = $formOld !== null ? (string) ($formOld['product_name'] ?? '') : (string) ($editing['product_name'] ?? '');
$oldCategoryId = $formOld !== null ? (int) ($formOld['category_id'] ?? 0) : (int) ($editing['category_id'] ?? 0);
$oldPrice = format_number_input($formOld !== null ? (string) ($formOld['price'] ?? '') : (string) ($editing['price'] ?? ''));
$oldCostPrice = format_number_input($formOld !== null ? (string) ($formOld['cost_price'] ?? '0') : (string) ($editing['cost_price'] ?? '0'));
$oldDesc = $formOld !== null ? (string) ($formOld['description'] ?? '') : (string) ($editing['description'] ?? '');
$oldColors = $formOld !== null ? (string) ($formOld['colors'] ?? '') : (string) ($data['editing_colors'] ?? '');

$editingVariants = $data['editing_variants'] ?? [];
$variantLabels = array_keys($editingVariants);
if ($variantLabels === []) {
    $variantLabels = ['S', 'M', 'L', 'XL'];
}
$oldVariantPrices = is_array($formOld['variant_price'] ?? null) ? $formOld['variant_price'] : [];
$oldVariantStocks = is_array($formOld['variant_stock'] ?? null) ? $formOld['variant_stock'] : [];
$variantPriceErrors = is_array($formErrors['variant_price'] ?? null) ? $formErrors['variant_price'] : [];
$variantStockErrors = is_array($formErrors['variant_stock'] ?? null) ? $formErrors['variant_stock'] : [];

$computedInitialStock = 0;
$resolvedVariants = [];
foreach ($variantLabels as $idx => $size) {
    $variantRow = $editingVariants[$size] ?? null;
    if (array_key_exists($size, $oldVariantPrices)) {
        $vPrice = (string) $oldVariantPrices[$size];
    } else {
        $vPrice = is_array($variantRow) ? (string) ($variantRow['price'] ?? '') : (string) ($variantRow ?? ($editing['price'] ?? ''));
    }
    $vPrice = format_number_input($vPrice);
    if (array_key_exists($size, $oldVariantStocks)) {
        $vStockRaw = (string) $oldVariantStocks[$size];
        $vStockNum = is_numeric($vStockRaw) ? max(0, (int) $vStockRaw) : 0;
    } elseif (is_array($variantRow)) {
        $vStockRaw = (string) ((int) ($variantRow['stock'] ?? 0));
        $vStockNum = max(0, (int) ($variantRow['stock'] ?? 0));
    } else {
        $defaultQty = (!$editing && $idx === 0) ? 1 : 0;
        $vStockRaw = (string) $defaultQty;
        $vStockNum = $defaultQty;
    }
    $computedInitialStock += $vStockNum;
    $resolvedVariants[$size] = [
        'price' => $vPrice,
        'stock' => $vStockRaw,
    ];
}

$editingGallery = $data['editing_gallery'] ?? [];
$editingColorImages = $data['editing_color_images'] ?? [];
$colorImagesByColor = [];
foreach ($editingColorImages as $ci) {
    $cKey = strtolower(trim((string) ($ci['color_name'] ?? '')));
    if ($cKey === '') {
        continue;
    }
    $colorImagesByColor[$cKey][] = [
        'id' => (int) $ci['color_image_id'],
        'color' => (string) $ci['color_name'],
        'image' => (string) $ci['image_name'],
    ];
}
$quickColorPresets = ['Black', 'White', 'Cream', 'Navy', 'Beige', 'Dusty Pink', 'Sage', 'Brown', 'Grey'];
$filters = $data['filters'] ?? ['search' => '', 'category' => 0];
$productsList = $data['products'] ?? [];
ob_start();
?>
<div class="card">
  <div class="product-form-header">
    <div>
      <h3><?= e($editing ? t('admin.products.edit') : t('admin.products.add')) ?></h3>
      <?php if ($editing): ?>
        <p class="section-sub" style="margin-top:3px;">
          <?= e($isId ? 'Sedang mengedit produk #' . (int) $editing['product_id'] . ' · ' . $editing['product_name'] : 'Editing product #' . (int) $editing['product_id'] . ' · ' . $editing['product_name']) ?>
        </p>
      <?php endif; ?>
    </div>
    <?php if ($editing): ?>
      <a class="btn btn-secondary btn-xs" href="products.php"><?= e($isId ? '+ Tambah Produk Baru' : '+ Add New Product') ?></a>
    <?php endif; ?>
  </div>

  <div id="draft-banner" class="draft-banner" hidden role="status" aria-live="polite">
    <span id="draft-banner-text"><?= e($isId ? 'Draf perubahan yang belum disimpan ditemukan.' : 'An unsaved draft was found for this form.') ?></span>
    <div class="draft-banner-actions">
      <button type="button" class="btn btn-xs" id="draft-restore-btn"><?= e($isId ? 'Pulihkan draf' : 'Restore draft') ?></button>
      <button type="button" class="btn btn-secondary btn-xs" id="draft-discard-btn"><?= e($isId ? 'Hapus draf' : 'Discard draft') ?></button>
    </div>
  </div>

  <form method="POST" action="products.php" enctype="multipart/form-data" id="admin-product-form"
        data-form-key="<?= e($formKey) ?>"
        data-form-saved="<?= $formJustSaved ? '1' : '0' ?>"
        data-has-server-old="<?= $formOld !== null ? '1' : '0' ?>"
        data-is-editing="<?= $editing ? '1' : '0' ?>"
        data-lang="<?= $isId ? 'id' : 'en' ?>"
        novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <?php if ($editing): ?>
      <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
    <?php endif; ?>

    <!-- Section 1: Basic Info -->
    <div class="product-form-section">
      <div class="section-head">
        <h4 class="section-title"><span class="section-step">1</span> <?= e($isId ? 'Informasi Dasar' : 'Basic Information') ?></h4>
      </div>
      <div class="form-grid-2">
        <div>
          <label for="field-product-name"><?= e(t('admin.products.name')) ?></label>
          <input id="field-product-name" type="text" name="product_name" value="<?= e($oldName) ?>"
                 class="<?= isset($formErrors['product_name']) ? 'input-invalid' : '' ?>"
                 aria-invalid="<?= isset($formErrors['product_name']) ? 'true' : 'false' ?>" required>
          <small class="field-feedback <?= isset($formErrors['product_name']) ? 'is-error' : '' ?>" data-feedback="product_name"><?= e((string) ($formErrors['product_name'] ?? '')) ?></small>
        </div>
        <div>
          <label for="field-category-id"><?= e(t('common.category')) ?></label>
          <select id="field-category-id" name="category_id"
                  class="<?= isset($formErrors['category_id']) ? 'input-invalid' : '' ?>"
                  aria-invalid="<?= isset($formErrors['category_id']) ? 'true' : 'false' ?>" required>
            <?php foreach (($data['categories'] ?? []) as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>" <?= $oldCategoryId === (int) $cat['category_id'] ? 'selected' : '' ?>>
                <?= e(category_label((string) $cat['category_name'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="field-feedback <?= isset($formErrors['category_id']) ? 'is-error' : '' ?>" data-feedback="category_id"><?= e((string) ($formErrors['category_id'] ?? '')) ?></small>
        </div>
      </div>
      <div style="margin-top:12px;">
        <label for="field-description"><?= e(t('common.description')) ?></label>
        <textarea id="field-description" name="description" rows="2"><?= e($oldDesc) ?></textarea>
      </div>
    </div>

    <!-- Section 2: Pricing, Cost & Total Stock -->
    <div class="product-form-section">
      <div class="section-head">
        <h4 class="section-title"><span class="section-step">2</span> <?= e($isId ? 'Harga, HPP & Total Stok' : 'Pricing, Cost & Total Stock') ?></h4>
        <p class="section-sub"><?= e($isId ? 'Harga jual awal otomatis menjadi harga default ukuran terkecil.' : 'Base selling price auto-fills the smallest and empty size variants.') ?></p>
      </div>
      <div class="form-grid-3">
        <div>
          <label for="field-price"><?= e(t('admin.products.price')) ?></label>
          <input id="field-price" type="text" inputmode="numeric" autocomplete="off" name="price" value="<?= e($oldPrice) ?>"
                 data-money-input
                 class="<?= isset($formErrors['price']) ? 'input-invalid' : '' ?>"
                 aria-invalid="<?= isset($formErrors['price']) ? 'true' : 'false' ?>" required>
          <small class="field-feedback <?= isset($formErrors['price']) ? 'is-error' : '' ?>" data-feedback="price"><?= e((string) ($formErrors['price'] ?? t('admin.products.price_hint'))) ?></small>
        </div>
        <div>
          <label for="field-cost-price"><?= e(t('admin.products.cost')) ?></label>
          <input id="field-cost-price" type="text" inputmode="numeric" autocomplete="off" name="cost_price" value="<?= e($oldCostPrice) ?>"
                 data-money-input
                 class="<?= isset($formErrors['cost_price']) ? 'input-invalid' : '' ?>"
                 aria-invalid="<?= isset($formErrors['cost_price']) ? 'true' : 'false' ?>">
          <small class="field-feedback <?= isset($formErrors['cost_price']) ? 'is-error' : '' ?>" data-feedback="cost_price"><?= e((string) ($formErrors['cost_price'] ?? t('admin.products.margin_hint'))) ?></small>
        </div>
        <div>
          <label for="field-stock"><?= e(t('common.stock')) ?></label>
          <input id="field-stock" type="number" name="stock" min="0" value="<?= (int) $computedInitialStock ?>"
                 class="input-readonly <?= isset($formErrors['stock']) ? 'input-invalid' : '' ?>"
                 aria-invalid="<?= isset($formErrors['stock']) ? 'true' : 'false' ?>" readonly required>
          <small class="field-feedback <?= isset($formErrors['stock']) ? 'is-error' : '' ?>" data-feedback="stock"><?= e((string) ($formErrors['stock'] ?? t('admin.products.stock_hint'))) ?></small>
        </div>
      </div>
    </div>

    <!-- Section 3: Size Variants & Inventory -->
    <div class="product-form-section">
      <div class="section-head">
        <h4 class="section-title"><span class="section-step">3</span> <?= e(t('admin.products.variant_prices')) ?></h4>
        <button type="button" class="btn btn-secondary btn-xs" id="apply-base-price-btn">
          <?= e($isId ? 'Terapkan harga jual ke semua ukuran' : 'Apply base price to all sizes') ?>
        </button>
      </div>
      <div class="form-grid">
        <?php foreach ($variantLabels as $idx => $size): ?>
          <?php
            $vData = $resolvedVariants[$size];
            $vpErr = (string) ($variantPriceErrors[$size] ?? '');
            $vsErr = (string) ($variantStockErrors[$size] ?? '');
          ?>
          <div class="variant-card">
            <label><?= e(t('admin.products.size_price', [':size' => $size])) ?></label>
            <input type="text" inputmode="numeric" autocomplete="off" name="variant_price[<?= e($size) ?>]"
                   value="<?= e($vData['price']) ?>"
                   placeholder="<?= e($oldPrice) ?>"
                   data-money-input
                   data-variant-price
                   data-variant-size="<?= e($size) ?>"
                   data-is-smallest="<?= $idx === 0 ? '1' : '0' ?>"
                   class="<?= $vpErr !== '' ? 'input-invalid' : '' ?>"
                   aria-invalid="<?= $vpErr !== '' ? 'true' : 'false' ?>">
            <small class="field-feedback <?= $vpErr !== '' ? 'is-error' : '' ?>" data-feedback="variant_price:<?= e($size) ?>"><?= e($vpErr) ?></small>

            <label style="margin-top:8px;"><?= e(t('admin.products.size_stock', [':size' => $size])) ?></label>
            <input type="number" name="variant_stock[<?= e($size) ?>]" min="0" step="1"
                   value="<?= e($vData['stock']) ?>"
                   data-variant-stock
                   data-variant-size="<?= e($size) ?>"
                   class="<?= $vsErr !== '' ? 'input-invalid' : '' ?>"
                   aria-invalid="<?= $vsErr !== '' ? 'true' : 'false' ?>" required>
            <small class="field-feedback <?= $vsErr !== '' ? 'is-error' : '' ?>" data-feedback="variant_stock:<?= e($size) ?>"><?= e($vsErr) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Section 4: Colors & Product Media (Unified) -->
    <div class="product-form-section">
      <div class="section-head">
        <h4 class="section-title"><span class="section-step">4</span> <?= e($isId ? 'Warna & Foto Produk' : 'Colors & Product Media') ?></h4>
        <p class="section-sub"><?= e($isId ? 'Foto utama untuk katalog, foto per warna otomatis tampil saat warna dipilih customer.' : 'Main image appears in the catalog; per-color photos switch when customers pick a color.') ?></p>
      </div>

      <div class="form-grid-2">
        <div class="media-box">
          <label for="field-image"><?= e(t('admin.products.image')) ?> <span class="field-note"><?= e($isId ? '(Thumbnail katalog & default)' : '(Catalog thumbnail & default)') ?></span></label>
          <input id="field-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input
                 class="<?= isset($formErrors['image']) ? 'input-invalid' : '' ?>">
          <small class="field-feedback <?= isset($formErrors['image']) ? 'is-error' : '' ?>" data-feedback="image"><?= e((string) ($formErrors['image'] ?? '')) ?></small>
          <img class="image-preview" data-image-preview src="<?= e(product_image_url($editing['image'] ?? '', true)) ?>" alt="<?= e(t('admin.products.preview_alt')) ?>">
        </div>

        <div class="media-box">
          <label><?= e(t('admin.products.gallery')) ?> <span class="field-note"><?= e($isId ? '(Opsional, foto umum semua warna)' : '(Optional, general photos for all colors)') ?></span></label>
          <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-gallery-input>
          <div class="gallery-preview" data-gallery-preview>
            <p class="field-note"><?= e(t('admin.products.gallery_preview_empty')) ?></p>
          </div>
          <?php if ($editing && $editingGallery !== []): ?>
            <div class="color-media-thumbs" style="margin-top:10px;">
              <?php foreach ($editingGallery as $galleryImage): ?>
                <div class="color-thumb-wrap">
                  <img src="../img/<?= e($galleryImage['image_name']) ?>" alt="<?= e($galleryImage['image_name']) ?>">
                  <button type="submit" form="delete-gallery-<?= (int) $galleryImage['image_id'] ?>" class="color-thumb-del"
                          title="<?= e(t('admin.products.remove_image')) ?>"
                          data-confirm="<?= e(t('admin.products.confirm_delete_image')) ?>">&times;</button>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div style="margin-top:14px;">
        <label for="field-colors"><?= e(t('admin.products.colors')) ?> <span class="field-note"><?= e(t('admin.products.colors_hint')) ?></span></label>
        <input id="field-colors" type="text" name="colors" value="<?= e($oldColors) ?>" placeholder="Black, Cream, Navy" style="width:100%;">
        <div class="color-quick-chips">
          <span class="chip-label"><?= e($isId ? 'Tambah cepat:' : 'Quick add:') ?></span>
          <?php foreach ($quickColorPresets as $presetColor): ?>
            <button type="button" class="color-chip-btn" data-add-color="<?= e($presetColor) ?>">
              <span class="color-swatch-dot" style="background:<?= e(color_swatch_hex($presetColor)) ?>;"></span>
              <?= e($presetColor) ?>
            </button>
          <?php endforeach; ?>
        </div>
        <div id="color-media-container" aria-live="polite"></div>
      </div>
    </div>

    <div class="form-action-bar">
      <div class="form-action-buttons">
        <button type="submit" class="btn" id="product-submit-btn"><?= e($editing ? t('admin.products.save_edit') : t('admin.products.add_button')) ?></button>
        <?php if ($editing): ?>
          <a class="btn btn-secondary" href="products.php"><?= e(t('common.cancel')) ?></a>
        <?php endif; ?>
      </div>
      <small id="draft-status" class="field-note" aria-live="polite"></small>
    </div>
  </form>
</div>

<?php if ($editing && $editingGallery !== []): ?>
  <?php foreach ($editingGallery as $galleryImage): ?>
    <form id="delete-gallery-<?= (int) $galleryImage['image_id'] ?>" method="POST" action="products.php" hidden>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_gallery_image">
      <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
      <input type="hidden" name="image_id" value="<?= (int) $galleryImage['image_id'] ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($editing && $editingColorImages !== []): ?>
  <?php foreach ($editingColorImages as $ci): ?>
    <form id="delete-color-image-<?= (int) $ci['color_image_id'] ?>" method="POST" action="products.php" hidden>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_color_image">
      <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
      <input type="hidden" name="color_image_id" value="<?= (int) $ci['color_image_id'] ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<div class="card">
  <div class="list-toolbar">
    <div>
      <h3 style="margin:0;"><?= e(t('admin.products.list')) ?></h3>
      <span class="record-count" id="products-live-count"><?= count($productsList) ?> <?= e($isId ? 'produk ditampilkan' : 'products shown') ?></span>
    </div>
    <form method="GET" action="products.php" class="list-filter-form">
      <div class="live-search-wrap">
        <input id="products-live-search" type="search" name="search" value="<?= e((string) ($filters['search'] ?? '')) ?>" placeholder="<?= e($isId ? 'Cari nama produk atau kategori...' : 'Search product name or category...') ?>" autocomplete="off">
        <button type="button" class="live-search-clear" id="products-search-clear" aria-label="<?= e($isId ? 'Bersihkan pencarian' : 'Clear search') ?>" hidden>&times;</button>
      </div>
      <select id="products-live-category" name="category" aria-label="<?= e(t('common.category')) ?>">
        <option value="0"><?= e($isId ? 'Semua Kategori' : 'All Categories') ?></option>
        <?php foreach (($data['categories'] ?? []) as $cat): ?>
          <option value="<?= (int) $cat['category_id'] ?>" <?= (int) ($filters['category'] ?? 0) === (int) $cat['category_id'] ? 'selected' : '' ?>>
            <?= e(category_label((string) $cat['category_name'])) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary"><?= e($isId ? 'Filter' : 'Filter') ?></button>
      <?php if (($filters['search'] ?? '') !== '' || (int) ($filters['category'] ?? 0) > 0): ?>
        <a class="btn btn-secondary" href="products.php"><?= e($isId ? 'Reset' : 'Reset') ?></a>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('admin.products.col_image')) ?></th>
          <th><?= e(t('admin.products.col_product')) ?></th>
          <th><?= e(t('admin.products.col_category')) ?></th>
          <th><?= e(t('admin.products.col_price')) ?></th>
          <th><?= e(t('admin.products.col_stock')) ?></th>
          <th><?= e(t('admin.products.col_action')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($productsList as $prod): ?>
          <?php
            $isRowEditing = $editing && (int) $editing['product_id'] === (int) $prod['product_id'];
            $rowStock = (int) $prod['stock'];
            $stockBadgeClass = $rowStock <= 0 ? 'badge-out' : ($rowStock <= 5 ? 'badge-low' : 'badge-ok');
          ?>
          <?php
            $pCatName = $prod['category_name'] ? category_label((string) $prod['category_name']) : '';
            $pSearchBlob = strtolower(trim((string) $prod['product_name'] . ' ' . $pCatName . ' ' . (string) $prod['price'] . ' #' . (int) $prod['product_id']));
          ?>
          <tr class="<?= $isRowEditing ? 'row-editing' : '' ?>"
              data-product-row
              data-search="<?= e($pSearchBlob) ?>"
              data-category-id="<?= (int) ($prod['category_id'] ?? 0) ?>">
            <td>
              <img class="admin-thumb" src="<?= e(product_image_url($prod['image'] ?? '', true)) ?>" alt="<?= e($prod['product_name']) ?>">
            </td>
            <td>
              <strong><?= e($prod['product_name']) ?></strong>
              <?php if ($isRowEditing): ?>
                <span class="badge badge-processing" style="margin-left:6px;"><?= e($isId ? 'Diedit' : 'Editing') ?></span>
              <?php endif; ?>
            </td>
            <td><?= e($prod['category_name'] ? category_label((string) $prod['category_name']) : '-') ?></td>
            <td><?= format_rupiah($prod['price']) ?></td>
            <td><span class="badge <?= $stockBadgeClass ?>"><?= $rowStock ?></span></td>
            <td class="action-cell">
              <a class="btn btn-secondary" href="products.php?edit=<?= (int) $prod['product_id'] ?>"><?= e(t('common.edit')) ?></a>
              <form method="POST" action="products.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('admin.products.confirm_delete')) ?>"><?= e(t('common.delete')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <tr id="products-live-empty" class="live-empty-row" hidden>
          <td colspan="6"><?= e($isId ? 'Tidak ada produk yang cocok dengan pencarian.' : 'No products match your search.') ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  var form = document.getElementById('admin-product-form');
  if (!form) return;

  var isId = form.dataset.lang === 'id';
  var formKey = form.dataset.formKey || 'create';
  var storageKey = 'fashionia_admin_product_draft_' + formKey;
  var hasServerOld = form.dataset.hasServerOld === '1';
  var formJustSaved = form.dataset.formSaved === '1';
  var existingColorImages = <?= json_encode($colorImagesByColor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var confirmDeleteColorMsg = <?= json_encode(t('admin.products.confirm_delete_color_image'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  var nameInput = document.getElementById('field-product-name');
  var categoryInput = document.getElementById('field-category-id');
  var priceInput = document.getElementById('field-price');
  var costInput = document.getElementById('field-cost-price');
  var stockInput = document.getElementById('field-stock');
  var descInput = document.getElementById('field-description');
  var colorsInput = document.getElementById('field-colors');
  var colorMediaContainer = document.getElementById('color-media-container');
  var applyAllBtn = document.getElementById('apply-base-price-btn');
  var submitBtn = document.getElementById('product-submit-btn');
  var draftBanner = document.getElementById('draft-banner');
  var draftRestoreBtn = document.getElementById('draft-restore-btn');
  var draftDiscardBtn = document.getElementById('draft-discard-btn');
  var draftStatus = document.getElementById('draft-status');

  var variantPriceInputs = Array.prototype.slice.call(form.querySelectorAll('[data-variant-price]'));
  var variantStockInputs = Array.prototype.slice.call(form.querySelectorAll('[data-variant-stock]'));

  var colorHexMap = {
    black:'#1c1c1c', hitam:'#1c1c1c', white:'#ffffff', putih:'#ffffff',
    cream:'#f1e5d0', krem:'#f1e5d0', beige:'#d8c3a5', khaki:'#c3b091',
    navy:'#1f2a44', biru:'#3b6ea5', blue:'#3b6ea5', denim:'#4e6f9e',
    red:'#b6363f', merah:'#b6363f', maroon:'#6e2233', green:'#3f7d5a',
    hijau:'#3f7d5a', olive:'#6b7a3a', pink:'#e8a3b4', rose:'#d9899b',
    brown:'#7a4b2a', coklat:'#7a4b2a', tan:'#c29a6b', grey:'#8a8a8a',
    gray:'#8a8a8a', abu:'#8a8a8a', silver:'#b9b9b9', yellow:'#e5c84b',
    gold:'#c9a24a', purple:'#7b5aa6', ungu:'#7b5aa6', orange:'#d9823b',
    'dusty pink':'#d8a1ad', sage:'#9caf88', charcoal:'#3d4045',
    mocha:'#7a5c49', emerald:'#1e6b52', champagne:'#e8d6b9',
    'light blue':'#9ec1e6', sand:'#d6c5a9', taupe:'#9c8c7c'
  };
  var getSwatchHex = function (name) {
    return colorHexMap[String(name || '').trim().toLowerCase()] || '#d9c7cf';
  };

  var parseColors = function (raw) {
    var out = [];
    var seen = {};
    String(raw || '').split(',').forEach(function (part) {
      var clean = part.trim().slice(0, 50);
      var key = clean.toLowerCase();
      if (clean && !seen[key]) {
        seen[key] = true;
        out.push(clean);
      }
    });
    return out.slice(0, 20);
  };

  // Preserve file inputs across color list edits by caching DOM cards per lowercase color key
  var colorCardCache = {};
  var removedColorKeys = {};
  var quickColorChips = Array.prototype.slice.call(form.querySelectorAll('[data-add-color]'));

  var syncQuickChipStates = function (activeColors) {
    var activeSet = {};
    activeColors.forEach(function (c) { activeSet[c.toLowerCase()] = true; });
    quickColorChips.forEach(function (btn) {
      var c = String(btn.getAttribute('data-add-color') || '').toLowerCase();
      btn.classList.toggle('is-selected', Boolean(activeSet[c]));
    });
  };

  var removeColorVariant = function (colorName) {
    var key = String(colorName || '').toLowerCase();
    var savedList = (existingColorImages && existingColorImages[key]) ? existingColorImages[key] : [];
    if (savedList.length > 0) {
      var confirmMsg = isId
        ? 'Hapus varian warna "' + colorName + '" dari produk ini?'
        : 'Remove color variant "' + colorName + '" from this product?';
      if (!window.confirm(confirmMsg)) return;
    }
    removedColorKeys[key] = true;
    delete colorCardCache[key];
    if (colorsInput) {
      var remaining = parseColors(colorsInput.value).filter(function (c) {
        return c.toLowerCase() !== key;
      });
      colorsInput.value = remaining.join(', ');
    }
    renderColorMediaSlots();
    saveDraft();
  };

  var renderColorMediaSlots = function () {
    if (!colorMediaContainer) return;
    var colors = parseColors(colorsInput ? colorsInput.value : '');
    Object.keys(existingColorImages || {}).forEach(function (k) {
      var list = existingColorImages[k] || [];
      if (list.length > 0 && !removedColorKeys[k] && !colors.some(function (c) { return c.toLowerCase() === k; })) {
        colors.push(list[0].color);
      }
    });
    syncQuickChipStates(colors);

    if (colors.length === 0) {
      colorMediaContainer.innerHTML = '<div class="color-media-empty">' +
        (isId
          ? 'Ketik nama warna di atas (atau klik chip warna cepat) untuk langsung meng-upload foto khusus per varian warna di sini.'
          : 'Enter color names above (or click a quick color chip) to attach photos directly to each color variant here.') +
        '</div>';
      return;
    }

    var grid = document.createElement('div');
    grid.className = 'color-media-grid';

    colors.forEach(function (colorName) {
      var key = colorName.toLowerCase();
      if (!colorCardCache[key]) {
        var card = document.createElement('div');
        card.className = 'color-media-card';

        var head = document.createElement('div');
        head.className = 'color-media-head';
        var title = document.createElement('span');
        title.className = 'color-media-title';
        var dot = document.createElement('span');
        dot.className = 'color-swatch-dot';
        dot.style.background = getSwatchHex(colorName);
        var labelText = document.createElement('span');
        labelText.textContent = colorName;
        title.appendChild(dot);
        title.appendChild(labelText);

        var savedList = (existingColorImages && existingColorImages[key]) ? existingColorImages[key] : [];
        var headRight = document.createElement('div');
        headRight.className = 'color-media-head-actions';
        var countBadge = document.createElement('span');
        countBadge.className = 'record-count';
        countBadge.textContent = savedList.length > 0
          ? (savedList.length + (isId ? ' foto' : ' saved'))
          : (isId ? 'Belum ada foto' : 'No photos');

        var removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'color-variant-remove-btn';
        removeBtn.textContent = isId ? 'Hapus' : 'Remove';
        removeBtn.title = (isId ? 'Hapus varian warna ' : 'Remove color variant ') + colorName;
        removeBtn.addEventListener('click', function () { removeColorVariant(colorName); });

        headRight.appendChild(countBadge);
        headRight.appendChild(removeBtn);
        head.appendChild(title);
        head.appendChild(headRight);
        card.appendChild(head);

        if (savedList.length > 0) {
          var thumbs = document.createElement('div');
          thumbs.className = 'color-media-thumbs';
          savedList.forEach(function (item) {
            var wrap = document.createElement('div');
            wrap.className = 'color-thumb-wrap';
            var img = document.createElement('img');
            img.src = '../img/' + item.image;
            img.alt = item.color;
            var delBtn = document.createElement('button');
            delBtn.type = 'submit';
            delBtn.setAttribute('form', 'delete-color-image-' + item.id);
            delBtn.className = 'color-thumb-del';
            delBtn.textContent = '\u00d7';
            delBtn.title = isId ? 'Hapus foto' : 'Delete photo';
            delBtn.addEventListener('click', function (ev) {
              if (confirmDeleteColorMsg && !window.confirm(confirmDeleteColorMsg)) {
                ev.preventDefault();
              }
            });
            wrap.appendChild(img);
            wrap.appendChild(delBtn);
            thumbs.appendChild(wrap);
          });
          card.appendChild(thumbs);
        }

        var fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.name = 'inline_color_images[' + colorName + '][]';
        fileInput.accept = 'image/jpeg,image/png,image/webp';
        fileInput.multiple = true;
        fileInput.setAttribute('aria-label', (isId ? 'Upload foto warna ' : 'Upload photos for ') + colorName);

        var previewWrap = document.createElement('div');
        previewWrap.className = 'color-media-thumbs';
        fileInput.addEventListener('change', function () {
          previewWrap.innerHTML = '';
          Array.prototype.slice.call(fileInput.files || []).forEach(function (file) {
            if (!file.type || file.type.indexOf('image/') !== 0) return;
            var wrap = document.createElement('div');
            wrap.className = 'color-thumb-wrap';
            var img = document.createElement('img');
            img.alt = file.name;
            img.src = URL.createObjectURL(file);
            wrap.appendChild(img);
            previewWrap.appendChild(wrap);
          });
        });

        card.appendChild(fileInput);
        card.appendChild(previewWrap);
        colorCardCache[key] = card;
      }
      grid.appendChild(colorCardCache[key]);
    });

    colorMediaContainer.innerHTML = '';
    colorMediaContainer.appendChild(grid);
  };

  // Quick color preset chips (click to add or toggle off)
  quickColorChips.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!colorsInput) return;
      var colorToAdd = btn.getAttribute('data-add-color') || '';
      var key = colorToAdd.toLowerCase();
      var current = parseColors(colorsInput.value);
      var exists = current.some(function (c) { return c.toLowerCase() === key; });
      if (exists) {
        removeColorVariant(colorToAdd);
      } else {
        delete removedColorKeys[key];
        current.push(colorToAdd);
        colorsInput.value = current.join(', ');
        renderColorMediaSlots();
        saveDraft();
      }
    });
  });

  var fmtRp = function (value) {
    var num = Math.round(Number(value) || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
  };
  var parseMoney = function (raw) {
    var digits = String(raw || '').replace(/[^\d]/g, '');
    if (digits === '') return NaN;
    return Number(digits);
  };
  var formatMoney = function (raw) {
    var digits = String(raw || '').replace(/[^\d]/g, '');
    if (digits === '') return '';
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };
  var formatMoneyInput = function (input) {
    if (!input) return;
    var value = String(input.value || '');
    var formatted = formatMoney(value);
    if (formatted === value) return;
    var caret = input.selectionStart;
    var digitsBefore = caret === null ? null : value.slice(0, caret).replace(/[^\d]/g, '').length;
    input.value = formatted;
    if (digitsBefore !== null && document.activeElement === input) {
      var pos = 0;
      var count = 0;
      while (pos < formatted.length && count < digitsBefore) {
        if (/\d/.test(formatted.charAt(pos))) count++;
        pos++;
      }
      input.setSelectionRange(pos, pos);
    }
  };

  var getFeedbackEl = function (key) {
    return form.querySelector('[data-feedback="' + key + '"]');
  };

  var setFeedback = function (input, key, message, state) {
    var el = getFeedbackEl(key);
    if (el) {
      el.textContent = message || '';
      el.classList.remove('is-error', 'is-ok', 'is-warning');
      if (state) el.classList.add('is-' + state);
    }
    if (input) {
      if (state === 'error') {
        input.classList.add('input-invalid');
        input.setAttribute('aria-invalid', 'true');
      } else {
        input.classList.remove('input-invalid');
        input.setAttribute('aria-invalid', 'false');
      }
    }
  };

  var meetsMinMargin = function (price, cost) {
    if (cost <= 0) return price > 0;
    return price > cost && price + 0.0001 >= cost * 1.05;
  };

  var calcTotalStock = function () {
    var total = 0;
    variantStockInputs.forEach(function (inp) {
      var raw = String(inp.value || '').trim();
      if (/^\d+$/.test(raw)) {
        total += parseInt(raw, 10);
      }
    });
    if (stockInput) stockInput.value = String(total);
    return total;
  };

  var validateForm = function (showAllRequired) {
    var firstInvalid = null;
    var markInvalid = function (el) {
      if (!firstInvalid && el) firstInvalid = el;
    };

    var nameVal = nameInput ? String(nameInput.value || '').trim() : '';
    if (showAllRequired && nameVal === '') {
      setFeedback(nameInput, 'product_name', isId ? 'Nama produk wajib diisi.' : 'Product name is required.', 'error');
      markInvalid(nameInput);
    } else if (nameVal !== '') {
      setFeedback(nameInput, 'product_name', '', '');
    }

    var costValRaw = costInput ? String(costInput.value || '').trim() : '0';
    var costVal = costValRaw === '' ? 0 : parseMoney(costValRaw);
    if (isNaN(costVal) || costVal < 0) {
      setFeedback(costInput, 'cost_price', isId ? 'HPP tidak boleh negatif.' : 'Cost price cannot be negative.', 'error');
      markInvalid(costInput);
    } else if (costVal > 0) {
      var minAllowed = Math.ceil(costVal * 1.05);
      setFeedback(
        costInput,
        'cost_price',
        (isId ? 'Harga jual minimal (HPP + 5%): ' : 'Minimum selling price (cost + 5%): ') + fmtRp(minAllowed),
        ''
      );
    } else {
      setFeedback(costInput, 'cost_price', isId ? 'Jika HPP diisi, harga jual wajib minimal 5% di atas HPP.' : 'If cost is set, selling price must be at least 5% above cost.', '');
    }

    var basePriceRaw = priceInput ? String(priceInput.value || '').trim() : '';
    var basePrice = basePriceRaw === '' ? NaN : parseMoney(basePriceRaw);
    if (basePriceRaw === '' && showAllRequired) {
      setFeedback(priceInput, 'price', isId ? 'Harga jual wajib diisi.' : 'Selling price is required.', 'error');
      markInvalid(priceInput);
    } else if (basePriceRaw !== '' && (isNaN(basePrice) || basePrice <= 0)) {
      setFeedback(priceInput, 'price', isId ? 'Harga jual harus lebih dari 0.' : 'Selling price must be greater than 0.', 'error');
      markInvalid(priceInput);
    } else if (!isNaN(basePrice) && basePrice > 0 && !isNaN(costVal) && costVal >= 0) {
      if (!meetsMinMargin(basePrice, costVal)) {
        var minReq = Math.ceil(costVal * 1.05);
        setFeedback(
          priceInput,
          'price',
          (isId ? 'Terlalu rendah. Minimal ' : 'Too low. Minimum ') + fmtRp(minReq) + (isId ? ' (5% di atas HPP).' : ' (5% above cost).'),
          'error'
        );
        markInvalid(priceInput);
      } else if (costVal > 0) {
        var profit = basePrice - costVal;
        var marginPct = (profit / costVal) * 100;
        setFeedback(
          priceInput,
          'price',
          'Margin +' + marginPct.toFixed(1) + '% (' + (isId ? 'untung ' : 'profit ') + fmtRp(profit) + ')',
          'ok'
        );
      } else {
        setFeedback(priceInput, 'price', isId ? 'Harga valid.' : 'Valid price.', 'ok');
      }
    }

    variantPriceInputs.forEach(function (inp) {
      var size = inp.dataset.variantSize || '';
      var raw = String(inp.value || '').trim();
      var effective = raw === '' ? basePrice : parseMoney(raw);
      if (raw !== '' && (isNaN(effective) || effective <= 0)) {
        setFeedback(inp, 'variant_price:' + size, isId ? 'Harga harus lebih dari 0.' : 'Price must be > 0.', 'error');
        markInvalid(inp);
      } else if (!isNaN(effective) && effective > 0 && !isNaN(costVal) && costVal >= 0 && !meetsMinMargin(effective, costVal)) {
        var minVar = Math.ceil(costVal * 1.05);
        setFeedback(inp, 'variant_price:' + size, (isId ? 'Minimal ' : 'Min ') + fmtRp(minVar) + ' (HPP + 5%).', 'error');
        markInvalid(inp);
      } else if (raw === '' && !isNaN(basePrice) && basePrice > 0) {
        setFeedback(inp, 'variant_price:' + size, (isId ? 'Ikuti harga dasar: ' : 'Uses base: ') + fmtRp(basePrice), '');
      } else {
        setFeedback(inp, 'variant_price:' + size, '', '');
      }
    });

    var hasStockError = false;
    variantStockInputs.forEach(function (inp) {
      var size = inp.dataset.variantSize || '';
      var raw = String(inp.value || '').trim();
      if (raw === '' || !/^\d+$/.test(raw)) {
        setFeedback(inp, 'variant_stock:' + size, isId ? 'Harus bilangan bulat >= 0.' : 'Must be a whole number >= 0.', 'error');
        hasStockError = true;
        markInvalid(inp);
      } else {
        setFeedback(inp, 'variant_stock:' + size, '', '');
      }
    });

    var totalStock = calcTotalStock();
    if (totalStock < 1 || hasStockError) {
      setFeedback(
        stockInput,
        'stock',
        isId ? 'Minimal 1 varian harus memiliki stok minimal 1 unit.' : 'At least 1 variant must have stock >= 1.',
        'error'
      );
      if (!firstInvalid && variantStockInputs[0]) firstInvalid = variantStockInputs[0];
    } else {
      setFeedback(
        stockInput,
        'stock',
        (isId ? 'Otomatis dihitung dari total varian (' : 'Auto-calculated from variants (') + totalStock + (isId ? ' unit).' : ' units).'),
        'ok'
      );
    }

    return firstInvalid;
  };

  variantPriceInputs.forEach(function (inp) {
    if (String(inp.value || '').trim() !== '') {
      inp.dataset.touched = '1';
    }
    inp.addEventListener('input', function () {
      formatMoneyInput(inp);
      inp.dataset.touched = String(inp.value || '').trim() === '' ? '' : '1';
      validateForm(false);
      saveDraft();
    });
  });

  if (priceInput) {
    priceInput.addEventListener('input', function () {
      formatMoneyInput(priceInput);
      var val = formatMoney(priceInput.value);
      variantPriceInputs.forEach(function (inp) {
        var isSmallest = inp.dataset.isSmallest === '1';
        var emptyOrAuto = inp.dataset.touched !== '1' || String(inp.value || '').trim() === '';
        if (emptyOrAuto || (isSmallest && inp.dataset.touched !== '1')) {
          inp.value = val;
        }
        inp.placeholder = val;
      });
      validateForm(false);
      saveDraft();
    });
  }
  if (costInput) {
    costInput.addEventListener('input', function () { formatMoneyInput(costInput); });
  }

  if (applyAllBtn) {
    applyAllBtn.addEventListener('click', function () {
      var val = priceInput ? formatMoney(priceInput.value) : '';
      if (!val || parseMoney(val) <= 0) {
        setFeedback(priceInput, 'price', isId ? 'Isi harga jual dasar terlebih dahulu.' : 'Enter a valid base selling price first.', 'error');
        if (priceInput) priceInput.focus();
        return;
      }
      variantPriceInputs.forEach(function (inp) {
        inp.value = val;
        inp.dataset.touched = '1';
      });
      validateForm(false);
      saveDraft();
    });
  }

  var readFormSnapshot = function () {
    var vp = {};
    var vs = {};
    variantPriceInputs.forEach(function (inp) { vp[inp.dataset.variantSize || ''] = inp.value; });
    variantStockInputs.forEach(function (inp) { vs[inp.dataset.variantSize || ''] = inp.value; });
    return {
      ts: Date.now(),
      product_name: nameInput ? nameInput.value : '',
      category_id: categoryInput ? categoryInput.value : '',
      price: priceInput ? priceInput.value : '',
      cost_price: costInput ? costInput.value : '',
      description: descInput ? descInput.value : '',
      colors: colorsInput ? colorsInput.value : '',
      variant_price: vp,
      variant_stock: vs
    };
  };

  var saveTimer = null;
  var saveDraft = function () {
    try {
      clearTimeout(saveTimer);
      saveTimer = setTimeout(function () {
        localStorage.setItem(storageKey, JSON.stringify(readFormSnapshot()));
        if (draftStatus) {
          draftStatus.textContent = isId ? 'Draf tersimpan otomatis.' : 'Draft auto-saved.';
        }
      }, 250);
    } catch (err) {}
  };

  var clearDraft = function () {
    try { localStorage.removeItem(storageKey); } catch (err) {}
    if (draftBanner) draftBanner.hidden = true;
    if (draftStatus) draftStatus.textContent = '';
  };

  var applyDraft = function (draft) {
    if (!draft) return;
    if (nameInput && typeof draft.product_name === 'string') nameInput.value = draft.product_name;
    if (categoryInput && draft.category_id) categoryInput.value = String(draft.category_id);
    if (priceInput && typeof draft.price === 'string') priceInput.value = draft.price;
    if (costInput && typeof draft.cost_price === 'string') costInput.value = draft.cost_price;
    if (descInput && typeof draft.description === 'string') descInput.value = draft.description;
    if (colorsInput && typeof draft.colors === 'string') colorsInput.value = draft.colors;
    if (draft.variant_price) {
      variantPriceInputs.forEach(function (inp) {
        var sz = inp.dataset.variantSize || '';
        if (Object.prototype.hasOwnProperty.call(draft.variant_price, sz)) {
          inp.value = draft.variant_price[sz];
          inp.dataset.touched = String(inp.value || '').trim() !== '' ? '1' : '';
        }
      });
    }
    if (draft.variant_stock) {
      variantStockInputs.forEach(function (inp) {
        var sz = inp.dataset.variantSize || '';
        if (Object.prototype.hasOwnProperty.call(draft.variant_stock, sz)) {
          inp.value = draft.variant_stock[sz];
        }
      });
    }
    if (draftBanner) draftBanner.hidden = true;
    renderColorMediaSlots();
    validateForm(false);
    if (draftStatus) draftStatus.textContent = isId ? 'Draf dipulihkan.' : 'Draft restored.';
  };

  if (formJustSaved) {
    clearDraft();
  } else if (!hasServerOld) {
    try {
      var rawDraft = localStorage.getItem(storageKey);
      if (rawDraft) {
        var parsedDraft = JSON.parse(rawDraft);
        if (parsedDraft && typeof parsedDraft === 'object') {
          var currentSnap = readFormSnapshot();
          var differs = parsedDraft.product_name !== currentSnap.product_name
            || parsedDraft.price !== currentSnap.price
            || parsedDraft.cost_price !== currentSnap.cost_price
            || parsedDraft.description !== currentSnap.description
            || parsedDraft.colors !== currentSnap.colors
            || JSON.stringify(parsedDraft.variant_price) !== JSON.stringify(currentSnap.variant_price)
            || JSON.stringify(parsedDraft.variant_stock) !== JSON.stringify(currentSnap.variant_stock);
          if (differs && draftBanner) {
            draftBanner.hidden = false;
            if (draftRestoreBtn) draftRestoreBtn.addEventListener('click', function () { applyDraft(parsedDraft); });
            if (draftDiscardBtn) draftDiscardBtn.addEventListener('click', clearDraft);
          }
        }
      }
    } catch (err) {}
  }

  [nameInput, categoryInput, costInput, descInput].forEach(function (inp) {
    if (!inp) return;
    inp.addEventListener('input', function () { validateForm(false); saveDraft(); });
    inp.addEventListener('change', function () {
      if (inp.hasAttribute('data-money-input')) formatMoneyInput(inp);
      validateForm(false);
      saveDraft();
    });
  });

  if (colorsInput) {
    colorsInput.addEventListener('input', function () { renderColorMediaSlots(); saveDraft(); });
    colorsInput.addEventListener('change', function () { renderColorMediaSlots(); saveDraft(); });
  }

  variantStockInputs.forEach(function (inp) {
    inp.addEventListener('input', function () { validateForm(false); saveDraft(); });
  });

  form.addEventListener('submit', function (event) {
    var firstInvalid = validateForm(true);
    if (firstInvalid) {
      event.preventDefault();
      firstInvalid.focus();
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (submitBtn) {
      submitBtn.disabled = true;
      setTimeout(function () { submitBtn.disabled = false; }, 3500);
    }
  });

  renderColorMediaSlots();
  if (!hasServerOld) {
    validateForm(false);
  } else {
    calcTotalStock();
  }

  // Live search for Product List table
  var pSearch = document.getElementById('products-live-search');
  var pClear = document.getElementById('products-search-clear');
  var pCat = document.getElementById('products-live-category');
  var pCount = document.getElementById('products-live-count');
  var pEmpty = document.getElementById('products-live-empty');
  var pRows = Array.prototype.slice.call(document.querySelectorAll('[data-product-row]'));

  var filterProductRows = function () {
    var q = pSearch ? String(pSearch.value || '').trim().toLowerCase() : '';
    var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
    var catId = pCat ? String(pCat.value || '0') : '0';
    if (pClear) pClear.hidden = q === '';
    var visible = 0;
    pRows.forEach(function (row) {
      var blob = row.getAttribute('data-search') || '';
      var rCat = row.getAttribute('data-category-id') || '0';
      var ok = tokens.every(function (tok) { return blob.indexOf(tok) !== -1; }) && (catId === '0' || rCat === catId);
      row.hidden = !ok;
      if (ok) visible++;
    });
    if (pEmpty) pEmpty.hidden = visible > 0 || pRows.length === 0;
    if (pCount && pRows.length > 0) {
      pCount.textContent = (tokens.length > 0 || catId !== '0')
        ? (isId ? 'Menampilkan ' + visible + ' dari ' + pRows.length + ' produk' : 'Showing ' + visible + ' of ' + pRows.length + ' products')
        : (pRows.length + (isId ? ' produk ditampilkan' : ' products shown'));
    }
  };
  if (pSearch) pSearch.addEventListener('input', filterProductRows);
  if (pCat) pCat.addEventListener('change', filterProductRows);
  if (pClear) {
    pClear.addEventListener('click', function () {
      if (pSearch) { pSearch.value = ''; pSearch.focus(); }
      filterProductRows();
    });
  }
  filterProductRows();
})();
</script>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
