# Progres gambar varian warna Fashionia

Semua gambar berukuran 900×900 JPEG dan disimpan di `img/`.
Nama file: `<nama_dasar_tanpa_ext>_<warna_slug>.jpg` (huruf kecil, spasi jadi `_`).

## Status: Selesai (64/64 gambar varian warna)
- Batch 1 (`f8a6934`): 25 gambar (produk 16–28, 30).
- Batch 2 (v10): 39 gambar (sisa produk 27, 29–35, dan seluruh produk 1–15).
- Seluruh 35 produk dan 94 kombinasi warna kini terpetakan ke gambar masing-masing (foto dasar + alt untuk warna dasar, dan gambar varian 900×900 untuk warna lainnya).

## Implementasi kode v10 (Selesai)
- `database/migration_v10.sql` & `database/db_sales_retail.sql`: tabel `product_color_images (color_image_id, product_id, color_name, image_name, sort_order)` berisi 116 baris pemetaan (94 warna + 22 foto alt).
- `includes/pricing.php`: helper `get_product_color_images()`.
- `app/controllers/product_details.php` & `views/store/product_details.view.php`: radio warna membawa atribut `data-color-images` (JSON) dan galeri awal mengikuti warna terpilih pertama.
- `assets/js/app.js`: mengganti foto utama, thumbnail, dan tombol prev/next secara dinamis saat pengguna memilih warna.
- Perbaikan wishlist: tombol favorit (`data-wishlist-toggle`) hanya tampil untuk pelanggan yang sudah login dan tersimpan per `user_id` (`fashionia_wishlist_u<id>`).
- `tools/verify.py`: skema SQLite, pengujian `data-color-images`, dan verifikasi wishlist khusus login telah diperbarui.
