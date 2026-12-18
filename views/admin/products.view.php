<?php
$pageTitle = t('admin.nav.products');
$activeMenu = 'products';
$searchAction = 'products.php';
$searchPlaceholder = t('admin.products.name') . '...';
$editing = $data['editing_product'] ?? null;
ob_start();
?>
<div class="card">
  <h3 style="margin-bottom:12px;"><?= e($editing ? t('admin.products.edit') : t('admin.products.add')) ?></h3>
  <form method="POST" action="products.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <?php if ($editing): ?>
      <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
    <?php endif; ?>
    <div class="form-grid">
      <div>
        <label><?= e(t('admin.products.name')) ?></label>
        <input type="text" name="product_name" value="<?= e($editing['product_name'] ?? '') ?>" required>
      </div>
      <div>
        <label><?= e(t('common.category')) ?></label>
        <select name="category_id" required>
          <?php foreach (($data['categories'] ?? []) as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $editing && (int) $editing['category_id'] === (int) $cat['category_id'] ? 'selected' : '' ?>>
              <?= e(category_label((string) $cat['category_name'])) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label><?= e(t('admin.products.price')) ?></label>
        <input type="number" name="price" min="0" step="100" value="<?= e((string) ($editing['price'] ?? '')) ?>" required>
        <small style="display:block;color:var(--text-muted);margin-top:4px;"><?= e(t('admin.products.price_hint')) ?></small>
      </div>
      <div>
        <label><?= e(t('admin.products.cost')) ?></label>
        <input type="number" name="cost_price" min="0" step="100" value="<?= e((string) ($editing['cost_price'] ?? '0')) ?>">
        <small style="display:block;color:var(--text-muted);margin-top:4px;"><?= e(t('admin.products.margin_hint')) ?></small>
      </div>
      <div>
        <label><?= e(t('common.stock')) ?></label>
        <input type="number" name="stock" min="0" value="<?= e((string) ($editing['stock'] ?? '0')) ?>" required>
        <small style="display:block;color:var(--text-muted);margin-top:4px;"><?= e(t('admin.products.stock_hint')) ?></small>
      </div>
      <div>
        <label><?= e(t('admin.products.image')) ?></label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input>
        <img class="image-preview" data-image-preview src="<?= !empty($editing['image']) ? '../img/' . e($editing['image']) : '' ?>" alt="<?= e(t('admin.products.preview_alt')) ?>" <?= empty($editing['image']) ? 'hidden' : '' ?>>
      </div>
    </div>
    <div style="margin-top:12px;">
      <label><?= e(t('admin.products.gallery')) ?> <span class="field-note"><?= e(t('admin.products.gallery_hint')) ?></span></label>
      <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-gallery-input>
      <div class="gallery-preview" data-gallery-preview>
        <p class="field-note"><?= e(t('admin.products.gallery_preview_empty')) ?></p>
      </div>
      <?php $editingGallery = $data['editing_gallery'] ?? []; ?>
      <?php if ($editing): ?>
        <?php if ($editingGallery !== []): ?>
          <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;">
            <?php foreach ($editingGallery as $galleryImage): ?>
              <div style="display:grid;gap:4px;justify-items:center;font-size:12px;text-align:center;">
                <img src="../img/<?= e($galleryImage['image_name']) ?>" alt="<?= e($galleryImage['image_name']) ?>" style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
                <button type="submit" form="delete-gallery-<?= (int) $galleryImage['image_id'] ?>" class="btn btn-danger" style="padding:4px 8px;font-size:12px;" data-confirm="<?= e(t('admin.products.confirm_delete_image')) ?>">
                  <?= e(t('admin.products.remove_image')) ?></button>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div style="margin-top:12px;">
      <label><?= e(t('common.description')) ?></label>
      <textarea name="description" rows="2"><?= e($editing['description'] ?? '') ?></textarea>
    </div>
    <div style="margin-top:14px;">
      <label><?= e(t('admin.products.variant_prices')) ?> <span class="field-note"><?= e(t('admin.products.variant_prices_hint')) ?></span></label>
      <div class="form-grid">
        <?php $editingVariants = $data['editing_variants'] ?? []; ?>
        <?php $variantLabels = array_keys($editingVariants); ?>
        <?php if ($variantLabels === []) { $variantLabels = ['S', 'M', 'L', 'XL']; } ?>
        <?php foreach ($variantLabels as $size): ?>
          <?php $variantRow = $editingVariants[$size] ?? null; ?>
          <?php $variantPrice = is_array($variantRow) ? ($variantRow['price'] ?? '') : ($variantRow ?? ($editing['price'] ?? '')); ?>
          <?php $variantStock = is_array($variantRow) ? (int) ($variantRow['stock'] ?? 0) : 0; ?>
          <div>
            <label><?= e(t('admin.products.size_price', [':size' => $size])) ?></label>
            <input type="number" name="variant_price[<?= e($size) ?>]" min="0" step="100"
                   value="<?= e((string) $variantPrice) ?>"
                   placeholder="<?= e((string) ($editing['price'] ?? '')) ?>">
            <label style="margin-top:6px;"><?= e(t('admin.products.size_stock', [':size' => $size])) ?></label>
            <input type="number" name="variant_stock[<?= e($size) ?>]" min="0" step="1" value="<?= $variantStock ?>" required>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div style="margin-top:12px;">
      <label><?= e(t('admin.products.colors')) ?> <span class="field-note"><?= e(t('admin.products.colors_hint')) ?></span></label>
      <input type="text" name="colors" value="<?= e((string) ($data['editing_colors'] ?? '')) ?>" placeholder="Black, Cream, Navy" style="width:100%;">
    </div>
    <div style="margin-top:14px;display:flex;gap:10px;">
      <button type="submit" class="btn"><?= e($editing ? t('admin.products.save_edit') : t('admin.products.add_button')) ?></button>
      <?php if ($editing): ?>
        <a class="btn btn-secondary" href="products.php"><?= e(t('common.cancel')) ?></a>
      <?php endif; ?>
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

<?php
$editingColorList = $data['editing_color_list'] ?? [];
$editingColorImages = $data['editing_color_images'] ?? [];
?>
<?php if ($editing): ?>
  <div class="card">
    <h3 style="margin-bottom:6px;"><?= e(t('admin.products.color_images_title')) ?></h3>
    <p class="field-note" style="margin-bottom:12px;"><?= e(t('admin.products.color_images_hint')) ?></p>
    <?php if ($editingColorImages !== []): ?>
      <div class="gallery-thumb-grid" style="margin-bottom:14px;">
        <?php foreach ($editingColorImages as $ci): ?>
          <div class="gallery-thumb-item">
            <img src="../img/<?= e($ci['image_name']) ?>" alt="<?= e($ci['color_name']) ?>">
            <span class="field-note" style="display:block;margin-top:4px;font-weight:600;"><?= e($ci['color_name']) ?></span>
            <form method="POST" action="products.php" style="margin-top:4px;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_color_image">
              <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
              <input type="hidden" name="color_image_id" value="<?= (int) $ci['color_image_id'] ?>">
              <button type="submit" class="btn btn-danger" style="padding:4px 8px;font-size:12px;" data-confirm="<?= e(t('admin.products.confirm_delete_color_image')) ?>"><?= e(t('common.delete')) ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form method="POST" action="products.php" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_color_images">
      <input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>">
      <div>
        <label><?= e(t('admin.products.color_image_color')) ?></label>
        <?php if ($editingColorList !== []): ?>
          <select name="color_name" required>
            <?php foreach ($editingColorList as $col): ?>
              <option value="<?= e($col) ?>"><?= e($col) ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input type="text" name="color_name" placeholder="Black" required>
        <?php endif; ?>
      </div>
      <div>
        <label><?= e(t('admin.products.color_image_files')) ?></label>
        <input type="file" name="color_images[]" accept="image/jpeg,image/png,image/webp" multiple required>
      </div>
      <button type="submit" class="btn btn-secondary"><?= e(t('admin.products.color_image_upload_btn')) ?></button>
    </form>
  </div>
<?php endif; ?>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('admin.products.list')) ?></h3>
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
        <?php $adminGallery = $data['editing_gallery'] ?? []; ?>
        <?php foreach (($data['products'] ?? []) as $prod): ?>
          <tr>
            <td>
              <?php if (!empty($prod['image'])): ?>
                <img class="admin-thumb" src="../img/<?= e($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>">
              <?php else: ?>
                <span class="admin-thumb admin-thumb-empty">—</span>
              <?php endif; ?>
            </td>
            <td><?= e($prod['product_name']) ?></td>
            <td><?= e($prod['category_name'] ? category_label((string) $prod['category_name']) : '-') ?></td>
            <td><?= format_rupiah($prod['price']) ?></td>
            <td><?= (int) $prod['stock'] ?></td>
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
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
