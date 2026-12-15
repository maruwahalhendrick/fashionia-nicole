# PRD — Backend Developer: Fashionia E-Commerce

- **Project:** Fashionia (Client: Nicole)
- **Repo:** `https://github.com/maruwahalhendrick/fashionia-nicole`
- **Owner:** Backend Dev / Backend Coding Agent
- **Stack:** PHP 8.2+ Native (`mysqli`), MariaDB 10.4+ / MySQL (`db_sales_retail`)

---

## 0. ATURAN KEPEMILIKAN FILE (WAJIB — ZERO-CONFLICT CONTRACT)

Project ini dikerjakan **secara paralel oleh 2 developer/coding agent** (Frontend & Backend). Arsitektur sudah dipisah menjadi **3 lapis** (`entry-point` → `app/controllers/` → `views/`).

### BOLEH DIEDIT OLEH BACKEND DEV / AGENT
- `config/*` (`database.php`, `test_connection.php`, `database.example.php`)
- `database/*` (`db_sales_retail.sql`, file migrasi SQL)
- `includes/*` (`bootstrap.php`, `auth.php`, `csrf.php`, `flash.php`, `format.php`, dan helper backend tambahan)
- `app/controllers/*.php` (seluruh 12 controller storefront & auth)
- `app/controllers/admin/*.php` (seluruh 9 controller admin panel)
- File aksi mutasi murni: `logout.php`, `add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `place_order.php`, `admin/update_stock.php`

### DILARANG DIEDIT OLEH BACKEND DEV / AGENT
- **SEMUA entry-point root & admin** (`index.php`, `welcome.php`, `login.php`, `register.php`, `forgot_password.php`, `reset_password.php`, `product_details.php`, `cart.php`, `checkout.php`, `order_success.php`, `my_orders.php`, `track_order.php`, `admin/dashboard.php`, `admin/products.php`, `admin/orders.php`, `admin/logistics.php`, `admin/inventory.php`, `admin/sales_profit.php`, `admin/marketing.php`, `admin/customers.php`, `admin/store_preview.php`, `admin_orders.php`, `footer.php`) — *file ini LOCKED!*
- `views/**` (milik Frontend)
- `assets/**` & `img/logo*` (milik Frontend)
- **Jangan mengubah key array `$data` atau nama field `POST`/`GET`** yang tercantum pada kontrak tanpa memperbarui kedua PRD.

---

## 1. Tujuan & Ruang Lingkup Backend

1. Menutup seluruh bug kritis & celah keamanan dari kode baseline klien Nicole.
2. Melengkapi seluruh logic bisnis & query database untuk fitur hasil diskusi tim:
   - Mesin pencarian produk + filter kategori (prepared statements 100%).
   - CRUD lengkap Produk (`create`, `update`, `delete` + upload gambar tervalidasi) & modifikasi Inventory (anti stok negatif).
   - Manajemen Orders dengan sinkronisasi `order_status` ↔ `payment_status` + detail item & modul Delivery.
   - Statistik nyata Dashboard Overview & Laporan **Sales & Profit** dengan filter tanggal & HPP (`cost_price`) akurat.
   - Manajemen **Marketing** (Promosi & Voucher CRUD + toggle status) & penerapan kode voucher di Checkout (`place_order.php`).
   - **Customer Management** (daftar customer, jumlah order, total belanja, detail riwayat) & **Admin View Store**.
3. Menjaga 100% kompatibilitas `$data` contract terhadap `views/` milik Frontend Dev.

---

## 2. Daftar Bug Kritis & Keamanan Baseline yang Harus Dituntaskan

| No | Area / File | Status Awal | Target Perbaikan Backend |
|---|---|---|---|
| 1 | `place_order.php` | Bug scope `$item`: pengurangan stok berada di **luar** loop `foreach`, hanya item terakhir yang terpotong | Pindahkan `UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?` **ke dalam** `foreach ($items as $item)` dalam transaksi atomic + cek `affected_rows === 1` |
| 2 | `place_order.php` | `order_number` pakai `rand(100, 999)` (rawan bentrok) | Ganti ke `'FASH' . date('YmdHis') . strtoupper(bin2hex(random_bytes(2)))` |
| 3 | `place_order.php` | Error memakai `die()` mentah; belum dukung `voucher_code` & belum simpan `cost_price` snapshot | Gunakan `set_flash('error', ...)` + redirect ke `checkout.php`; dukung validasi voucher & simpan `cost_price` di `order_items` |
| 4 | `add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `place_order.php`, `admin/update_stock.php` | Belum pakai `includes/bootstrap.php` dan belum verifikasi CSRF | Migrasi ke `require_once .../includes/bootstrap.php`, `require_login()` / `require_admin()`, dan `verify_csrf_or_redirect(...)` |
| 5 | `admin/update_stock.php` | Tidak menolak nilai stok negatif | Validasi `$stock >= 0`; tolak input negatif dengan `set_flash('error', ...)` |
| 6 | `app/controllers/admin/products.php` | Baru mendukung `create` tanpa upload gambar, belum ada `update` & `delete` | Lengkapi `create`, `update`, `delete` + upload gambar aman ke `img/` (MIME check `jpeg/png/webp`, maks 2MB, rename aman `prod_<uniqid>.<ext>`) |
| 7 | `app/controllers/admin/orders.php` | Baru memuat header order; belum memuat `items[]` per order & belum set `payment_date` saat `Paid` | Sertakan array `items[]` per order, set `payment_date = CURRENT_TIMESTAMP` saat `payment_status = 'Paid'`, dan kembalikan stok jika order diubah ke `Cancelled` |
| 8 | `app/controllers/admin/dashboard.php` & `sales_profit.php` | Masih memakai estimasi margin 35% (placeholder) sebelum migrasi `cost_price` | Hitung HPP & laba nyata dari `order_items.cost_price` (fallback `products.cost_price` jika 0) dan kurangi `orders.discount_amount` |
| 9 | `app/controllers/admin/marketing.php` | Baru punya `add_promotion` & `add_voucher`, belum ada toggle status / edit / hapus | Tambah aksi `toggle_promotion`, `delete_promotion`, `toggle_voucher`, `delete_voucher` + CSRF |
| 10 | `app/controllers/admin/logistics.php` | Baru read-only | Tambah handler `POST` cepat untuk update status kirim (`Processing` / `Shipped` / `Delivered`) + CSRF |
| 11 | `app/controllers/forgot_password.php` | Sudah memblokir akun admin; perlu penguatan verifikasi customer | Wajibkan cocokkan `email` + `phone` terdaftar (atau tetap dokumentasikan jelas sebagai simulasi localhost) + verifikasi CSRF |
| 12 | Semua controller `POST` | Pastikan semua handler `POST` memverifikasi CSRF | Panggil `verify_csrf_or_redirect(...)` di semua controller (`login`, `register`, `forgot_password`, `reset_password`, `admin/products`, `admin/orders`, `admin/logistics`, `admin/marketing`) |
| 13 | `database/db_sales_retail.sql` | Belum ada kolom `cost_price`, `voucher_code`, `discount_amount`; `payments` semua `Pending`; `promotions` & `vouchers` kosong | Update dump SQL dengan kolom tambahan, sinkronisasi `payments` untuk 6 order awal, dan seed 2–3 promo & voucher aktif |

---

## 3. Skema Migrasi Database (`database/db_sales_retail.sql`)

Tambahkan kolom berikut pada definisi tabel dan sediakan juga script migrasi `database/migration_v2.sql` untuk database yang sudah terlanjur di-import:

1. **`products`:** tambah `cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00` (isi seed ~60%–65% dari `price` untuk 15 produk awal).
2. **`order_items`:** tambah `cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00` (isi nilai historis untuk 6 `order_items` awal).
3. **`orders`:** tambah `voucher_code VARCHAR(50) DEFAULT NULL` dan `discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00`.
4. **Sinkronisasi `payments`:**
   - Order `Delivered` (ID 1, 2, 4) → `payment_status = 'Paid'`, `payment_date = created_at`.
   - Order `Shipped` E-Wallet (ID 6) → `payment_status = 'Paid'`, `payment_date = created_at`.
5. **Seed `promotions` & `vouchers`:**
   - Minimal 2 promo aktif (`New Season Sale 15%`, `Payday Discount Rp 30.000`).
   - Minimal 2 voucher aktif (`WELCOME10` 10% min Rp 150.000, `HEMAT25K` Rp 25.000 min Rp 200.000).

---

## 4. Kontrak Return `$data` per Controller (Wajib Cocok dengan `PRD_FRONTEND.md`)

### 4.1 Storefront & Auth Controllers (`app/controllers/*.php`)
- `welcome.php` → `['user', 'flashes']`
- `login.php` → `['error', 'old' => ['email'], 'flashes']`
- `register.php` → `['error', 'success', 'old' => ['full_name', 'email', 'phone'], 'flashes']`
- `forgot_password.php` → `['message', 'error', 'reset_link', 'flashes']`
- `reset_password.php` → `['valid_token', 'error', 'success', 'flashes']`
- `index.php` → `['categories', 'products', 'promotions', 'cart_count', 'filters' => ['category', 'search'], 'flashes']`
- `product_details.php` → `['product', 'flashes']`
- `cart.php` → `['items', 'subtotal', 'cart_count', 'flashes']`
- `checkout.php` → `['items', 'subtotal', 'payment_methods', 'flashes']`
- `order_success.php` → `['order', 'flashes']`
- `my_orders.php` → `['orders', 'flashes']` *(tiap order memuat `payment_method`, `payment_status`, `items[]`)*
- `track_order.php` → `['query_order', 'order', 'steps', 'flashes']`

### 4.2 Admin Controllers (`app/controllers/admin/*.php`)
- `dashboard.php` → `['stats' => ['total_sales', 'total_profit', 'total_orders', 'low_stock_count', 'out_of_stock_count', 'total_customers'], 'recent_orders', 'low_stock_products', 'flashes']`
- `products.php` → `['products', 'categories', 'editing_product', 'filters' => ['search', 'category'], 'flashes']`
- `orders.php` → `['orders', 'order_statuses', 'payment_statuses', 'filters' => ['search', 'status'], 'flashes']`
- `logistics.php` → `['deliveries', 'filters' => ['search'], 'flashes']`
- `inventory.php` → `['products', 'summary' => ['total_sku', 'low_stock', 'out_of_stock'], 'filters' => ['filter', 'search'], 'flashes']`
- `sales_profit.php` → `['rows', 'summary' => ['total_orders', 'total_revenue', 'total_cogs', 'total_profit', 'margin_percent'], 'filters' => ['start_date', 'end_date'], 'flashes']`
- `marketing.php` → `['promotions', 'vouchers', 'flashes']`
- `customers.php` → `['customers', 'filters' => ['search'], 'flashes']`
- `store_preview.php` → `['categories', 'products', 'filters' => ['category', 'search'], 'flashes']`

---

## 5. Urutan Prioritas & Acceptance Criteria Backend

### P0 — Kritis & Demo Blocker
- [ ] Update `database/db_sales_retail.sql` + buat `database/migration_v2.sql` (`cost_price`, `voucher_code`, `discount_amount`, sync `payments`, seed `promotions` & `vouchers`).
- [ ] Refactor & perbaiki `place_order.php` (loop stok atomic, nomor order unik, snapshot `cost_price`, validasi voucher, CSRF, flash error tanpa `die()`).
- [ ] Refactor `add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `logout.php`, `admin/update_stock.php` agar memakai `includes/bootstrap.php`, validasi CSRF, dan blokir stok negatif.
- [ ] Lengkapi CRUD + upload gambar aman di `app/controllers/admin/products.php` (`create`, `update`, `delete` dengan proteksi FK).

### P1 — Fitur Lengkap & Hardening
- [ ] Lengkapi `app/controllers/admin/orders.php` (`items[]` per order, sinkronisasi `payment_date`, restock saat `Cancelled`, CSRF).
- [ ] Update `app/controllers/admin/dashboard.php` & `sales_profit.php` agar memakai `cost_price` nyata (bukan estimasi 35%).
- [ ] Lengkapi `app/controllers/admin/marketing.php` (toggle/hapus promo & voucher) dan `app/controllers/admin/logistics.php` (update status kirim cepat).
- [ ] Aktifkan `verify_csrf_or_redirect()` pada seluruh controller `POST` (termasuk `login`, `register`, `forgot_password`, `reset_password`).

### P2 — Verifikasi End-to-End
- [ ] Import `database/db_sales_retail.sql` ke DB bersih tanpa error.
- [ ] Test **Demo Customer:** Register → Login → Search `?search=sneakers` → Add 2 produk berbeda ke Cart → Checkout dengan voucher → cek stok KEDUA produk berkurang akurat → cek `my_orders.php` & `track_order.php`.
- [ ] Test **Demo Admin:** Login Admin → cek metrik `dashboard.php` → Add/Edit/Delete produk + upload gambar → Update stok di `inventory.php` (tolak stok negatif) → Update status order & payment di `orders.php` → Cek `customers.php` → Filter tanggal di `sales_profit.php` → Cek `marketing.php` & `store_preview.php`.
- [ ] Zero PHP Fatal Error, Warning, atau Notice di seluruh alur.
