# Progres gambar varian warna Fashionia

Catatan serah terima untuk melanjutkan fitur gambar per warna.
Semua gambar berukuran 900×900 JPEG dan disimpan di `img/`.
Nama file: `<nama_dasar_tanpa_ext>_<warna_slug>.jpg` (huruf kecil, spasi jadi `_`).

## Sudah jadi di repo (25 gambar)
produk 16 (prod_women_dress): navy, dusty_pink (Cream = foto dasar)
produk 17 (prod_women_blouse): white, black (Sage = foto dasar)
produk 18 (prod_women_blazer): beige, navy (Charcoal = foto dasar)
produk 19 (prod_women_skirt): black, olive (Mocha = foto dasar)
produk 20 (prod_women_cardigan): dusty_pink, grey (Cream = foto dasar)
produk 21 (prod_women_set): black, champagne (Emerald = foto dasar)
produk 22 (prod_men_shirt): white, black (Light Blue = foto dasar)
produk 23 (prod_men_tshirt): white, sand (Black = foto dasar)
produk 24 (prod_men_jacket): black, navy (Olive = foto dasar)
produk 25 (prod_men_chinos): navy, black (Khaki = foto dasar)
produk 26 (prod_men_polo): white, maroon (Navy = foto dasar)
produk 27 (prod_shoes_canvas): black (White = foto dasar)
produk 28 (prod_shoes_loafers): black (Brown = foto dasar)
produk 30 (prod_shoes_boots): brown (Taupe = foto dasar)

## Belum dibuat (39 gambar)
- 27 Navy: `prod_shoes_canvas_navy.jpg`
- 29 Black: `prod_shoes_sandals_black.jpg`
- 30 Black: `prod_shoes_boots_black.jpg`
- 31 Black, Cream: `prod_bags_tote_black.jpg`, `prod_bags_tote_cream.jpg`
- 32 Brown, Cream: `prod_bags_sling_brown.jpg`, `prod_bags_sling_cream.jpg`
- 33 Black, Grey: `prod_bags_backpack_black.jpg`, `prod_bags_backpack_grey.jpg`
- 34 Gold, Black: `prod_acc_watch_gold.jpg`, `prod_acc_watch_black.jpg`
- 35 Navy, Beige: `prod_acc_cap_navy.jpg`, `prod_acc_cap_beige.jpg`
- Produk 1–15 (26 gambar), foto dasar `women1..4.jpeg`, `men1..3.jpeg`, `shoes1..3.jpeg`, `bags1..3.jpeg`, `accessories1..2.jpeg`:
  - 1 (women1, alt women1_alt): Black, Navy (Cream = foto dasar)
  - 2 (women2): Black, White, Cream
  - 3 (women3): Black, Cream
  - 4 (women4): Black, Navy
  - 5 (men1): Navy, Grey (Black = foto dasar)
  - 6 (men2): White, Black, Navy
  - 7 (men3): Grey (Black = foto dasar)
  - 8 (shoes1): White (Black = foto dasar)
  - 9 (shoes2): Black (Cream = foto dasar)
  - 10 (shoes3): White (Black = foto dasar)
  - 11 (bags1, alt bags1_alt): Brown (Black = foto dasar)
  - 12 (bags2): Brown, Black, Cream
  - 13 (bags3): Brown (Black = foto dasar)
  - 14 (accessories1): Gold, Silver (Black = foto dasar)
  - 15 (accessories2): Silver (Gold = foto dasar)

## Daftar warna semua produk (dari tabel `product_colors`)
1: Black, Cream, Navy — 2: Black, White, Cream — 3: Black, Cream — 4: Black, Navy — 5: Black, Navy, Grey
6: White, Black, Navy — 7: Black, Grey — 8: Black, White — 9: Cream, Black — 10: Black, White
11: Black, Brown — 12: Brown, Black, Cream — 13: Black, Brown — 14: Gold, Silver, Black — 15: Gold, Silver
16: Cream, Navy, Dusty Pink — 17: White, Sage, Black — 18: Charcoal, Beige, Navy — 19: Black, Olive, Mocha
20: Cream, Dusty Pink, Grey — 21: Emerald, Black, Champagne — 22: White, Light Blue, Black — 23: Black, White, Sand
24: Black, Olive, Navy — 25: Khaki, Navy, Black — 26: Navy, White, Maroon — 27: White, Black, Navy
28: Brown, Black — 29: Tan, Black — 30: Taupe, Black, Brown — 31: Tan, Black, Cream — 32: Black, Brown, Cream
33: Black, Grey, Navy — 34: Silver, Gold, Black — 35: Black, Navy, Beige

## Rencana kode (belum dikerjakan)
- Migrasi v10: tabel `product_color_images (color_image_id, product_id, color_name, image_name, sort_order)`.
- Simpan pemetaan warna → gambar (foto dasar + alt untuk warna yang cocok, gambar baru untuk warna lain).
- Helper `get_product_color_images()` di `includes/pricing.php`.
- PDP: radio warna punya `data-color-images` (JSON), galeri ganti gambar + thumbnail saat warna berubah (`assets/js/app.js`).
- Sinkron `database/db_sales_retail.sql`, DB live, `tools/verify.py`, dokumentasi.
