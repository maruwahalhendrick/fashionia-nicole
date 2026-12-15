# PRD — Backend Developer: Fashionia E-Commerce

- **Project:** Fashionia (Client: Nicole)
- **Repo:** `https://github.com/maruwahalhendrick/fashionia-nicole`
- **Stack:** PHP 8.2+ Native (`mysqli`), MariaDB 10.4+ / MySQL (`db_sales_retail`)
- **Target:** Backend stabil, bebas crash saat demo, transaksi stok & pembayaran akurat, keamanan dasar (prepared statements, CSRF, session hardening) terpenuhi, serta seluruh modul Admin & Storefront dari hasil diskusi berfungsi penuh.

---

## 1. Tujuan & Ruang Lingkup Backend

1. **Menutup semua bug kritis & celah keamanan** yang ditemukan pada baseline kode klien Nicole.
2. **Menyediakan seluruh logic & query** untuk fitur hasil diskusi tim:
   - Mesin pencarian produk + filter kategori.
   - CRUD lengkap Produk (termasuk upload gambar aman) & modifikasi Inventory.
   - Manajemen Orders dengan sinkronisasi status pembayaran & pengiriman + modul Delivery.
   - Statistik Dashboard Overview & Laporan **Sales & Profit** berbasis filter tanggal.
   - Manajemen **Marketing** (Promosi & Voucher) + dukungan validasi voucher saat checkout.
   - **Customer Management** (daftar customer, agregasi order & total belanja, detail riwayat).
   - **Admin View Store** (akses pratinjau toko aman khusus role `admin`).
3. **Menyediakan struktur helper & kontrak data yang rapi** sehingga Frontend Dev dapat bekerja paralel tanpa konflik.

---

## 2. Perbaikan Wajib pada Baseline (Audit Findings)

| No | File | Masalah Saat Ini | Solusi Wajib |
|----|------|------------------|--------------|
| 1 | Semua file `.php` | Baris kosong di line 1 sebelum `<?php` menyebabkan `headers already sent` jika `output_buffering` off | Hapus semua karakter/baris kosong sebelum `<?php` di seluruh file |
| 2 | `place_order.php` | Blok `UPDATE products SET stock = stock - ?` berada **di luar** `foreach ($items as $item)` → saat beli >1 produk, hanya stok item terakhir yang berkurang | Pindahkan prepared statement & eksekusi pengurangan stok **ke dalam** `foreach ($items as $item)` di dalam transaksi `BEGIN/COMMIT/ROLLBACK` |
| 3 | `index.php` | Form `?search=` tidak diproses sama sekali; `$category_id` masih pakai interpolasi string SQL | Gunakan prepared statement yang mendukung filter `category_id`, `search` (`LIKE` pada `product_name` & `description`), atau kombinasi keduanya |
| 4 | `admin/orders.php` & `admin_orders.php` | `admin/orders.php` kosong (0 byte), logic ada di root `admin_orders.php` | Pindahkan & sempurnakan modul orders ke `admin/orders.php`; buat `admin_orders.php` redirect ke `admin/orders.php` agar backward-compatible |
| 5 | `admin/products.php` | Hanya punya handler `POST` tambah produk, tidak ada list/edit/delete/upload gambar | Bangun CRUD lengkap (List, Create, Update, Delete + upload gambar tervalidasi) |
| 6 | `payments` ↔ `orders` | Semua `payment_status` di DB tetap `Pending` walau `order_status` sudah `Shipped`/`Delivered` | Sinkronkan seed data + tambah aksi update `payment_status` di `admin/orders.php` (dan sinkronisasi otomatis saat status order diubah ke `Delivered` untuk COD, atau kontrol eksplisit oleh admin) |
| 7 | `place_order.php` | `order_number` pakai `rand(100, 999)` (rawan bentrok) | Ganti ke `"FASH" . date("YmdHis") . strtoupper(bin2hex(random_bytes(2)))` |
| 8 | `forgot_password.php` | Mencetak link reset password langsung ke layar hanya dengan input email (celah takeover akun admin) | Untuk akun `admin`, tolak reset via halaman publik ini; untuk demo localhost customer, batasi & tampilkan catatan simulasi yang aman (atau wajib verifikasi email + nomor HP terdaftar sebelum reset) |
| 9 | `admin/marketing.php` | `ini_set('display_errors', 1)` hardcoded di atas file | Hapus `display_errors` hardcoded; pusatkan error handling di `config/app.php` (default off untuk demo) |
| 10 | `admin/update_stock.php` | Tidak menolak nilai stok negatif | Validasi `$stock >= 0`; tolak input negatif dengan flash error |
| 11 | `login.php` | Tidak memanggil `session_regenerate_id(true)` | Panggil `session_regenerate_id(true)` segera setelah `password_verify()` berhasil |
| 12 | Semua form `POST` | Belum ada proteksi CSRF | Buat helper `includes/csrf.php` dan wajibkan verifikasi token di seluruh endpoint `POST` |
| 13 | `config/database.php` | Hardcode `root` tanpa password | Dukung environment variable (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`) dengan fallback localhost dev yang jelas + siapkan contoh `config/database.example.php` |

---

## 3. Perubahan & Pembaruan Database (`database/db_sales_retail.sql`)

Skema 14 tabel yang sudah ada dipertahankan dengan sedikit penambahan yang terukur untuk mendukung **Sales & Profit** dan **Voucher**:

### 3.1 Penambahan Kolom (Migrasi Aman)
1. **`products.cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00`**
   - Digunakan untuk menghitung HPP & Laba pada fitur **Sales & Profit**.
   - Isi nilai seed realistis untuk 15 produk awal (misal ~60%–65% dari harga jual).
2. **`order_items.cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00`**
   - Snapshot harga modal saat transaksi terjadi, sehingga perubahan harga modal produk di masa depan tidak merusak laporan laba historis.
3. **`orders.voucher_code VARCHAR(50) DEFAULT NULL` & `orders.discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00`**
   - Menyimpan kode voucher & nominal potongan jika customer memakai voucher saat checkout.
4. *(Opsional untuk integritas relasi)* Tambahkan `FOREIGN KEY` `payments.order_id -> orders.order_id` dan `orders.voucher_code` bila diperlukan.

### 3.2 Pembaruan Seed Data Demo
- Perbarui `payments.payment_status` agar konsisten dengan status order sampel (order `Delivered` → `Paid`, `Shipped` E-Wallet → `Paid`, `Pending` COD → `Pending`).
- Isi minimal **2–3 baris contoh** di tabel `promotions` dan **2–3 baris contoh** di tabel `vouchers` (mis. `WELCOME10` 10% min Rp150.000, `HEMAT25K` Rp25.000 min Rp200.000) agar halaman Marketing & fitur voucher langsung bisa didemokan.
- Pastikan tersedia akun demo dengan password yang diketahui untuk panduan demo (dokumentasikan di `README.md`, bukan di kode produksi).

---

## 4. Arsitektur Shared Helpers (`includes/`)

Agar kode tidak berulang di 25+ file dan mudah dirawat bersama Frontend Dev:

```text
includes/
  bootstrap.php    # Start session aman (HttpOnly, SameSite=Lax), load config/database.php, load helpers
  auth.php         # require_login(), require_admin(), current_user()
  csrf.php         # csrf_token(), verify_csrf_or_die()
  flash.php        # set_flash($type, $msg), get_flashes()
  format.php       # format_rupiah($num), e($str)
```

---

## 5. Spesifikasi Endpoint & Logic per Modul

### 5.1 Storefront & Customer Flow

#### A. Mesin Pencarian & Filter Katalog (`index.php`)
- **Input `GET`:** `category` (int, opsional), `search` (string trim, opsional).
- **Query:** Prepared statement dinamis:
  - Jika keduanya kosong → semua produk (`ORDER BY product_id DESC`).
  - Jika `category > 0` → filter `category_id = ?`.
  - Jika `search !== ''` → filter `(product_name LIKE ? OR description LIKE ?)` dengan `"%$search%"`.
  - Bisa dikombinasikan (`category > 0` DAN `search !== ''`).
- Ambil juga daftar promo aktif (`status = 'active'` dan tanggal berlaku mencakup hari ini) serta jumlah item keranjang user aktif untuk badge navbar.

#### B. Auth (`login.php`, `register.php`, `logout.php`, `forgot_password.php`, `reset_password.php`)
- **`register.php`:** Validasi email unik, panjang password min 6 karakter, hash dengan `password_hash(..., PASSWORD_DEFAULT)`.
- **`login.php`:** Prepared statement, `password_verify()`, `session_regenerate_id(true)`, redirect `admin` → `admin/dashboard.php`, `customer` → `index.php`.
- **`forgot_password.php`:** Jangan tampilkan reset link untuk akun ber-role `admin`; untuk simulasi lokal customer wajib cocokkan `email` + `phone` terdaftar sebelum membuat token sesi yang berlaku 15 menit.

#### C. Keranjang & Checkout (`add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `checkout.php`, `place_order.php`)
- Semua endpoint mutasi wajib `POST` + `verify_csrf_or_die()` + `require_login()`.
- **`add_to_cart.php` / `update_cart.php`:** Cek stok produk aktual sebelum menambah/mengubah qty; jangan pernah izinkan qty `<= 0` atau melebihi stok.
- **`place_order.php`:**
  1. Validasi input pengiriman (`recipient_name`, `phone`, `full_address`, `city`) & `payment_method` (`COD`, `Bank Transfer`, `E-Wallet`).
  2. Validasi `voucher_code` (opsional): cek ada di tabel `vouchers`, `status = 'active'`, tanggal berlaku valid, `subtotal >= minimum_purchase`, serta `usage_limit` belum habis; hitung `discount_amount` (tidak boleh melebihi subtotal).
  3. Mulai transaksi (`mysqli_begin_transaction`):
     - Insert `addresses`.
     - Insert `orders` (`order_number` unik, `total_amount = subtotal - discount_amount`, `voucher_code`, `discount_amount`, `order_status = 'Pending'`).
     - Loop `foreach ($items as $item)`:
       - Insert `order_items` (sertakan snapshot `price` & `cost_price`).
       - Jalankan `UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?`; jika `affected_rows !== 1`, `throw new Exception(...)` → rollback!
     - Insert `payments` (`payment_method`, `payment_status`: `'Pending'` untuk `COD`, atau `'Paid'` / `'Pending'` sesuai aturan simulasi pembayaran yang jelas + `payment_date` saat `Paid`).
     - Hapus `cart_items` milik `cart_id`.
     - Commit transaksi → redirect ke `order_success.php?order=...`.
  4. Jika terjadi error → `mysqli_rollback($conn)`, set flash error ramah pengguna (jangan `die()` mentah), redirect balik ke `checkout.php`.

#### D. Riwayat & Pelacakan Pesanan (`my_orders.php`, `track_order.php`)
- **`my_orders.php`:** Join `orders`, `order_items`, dan `payments` agar customer melihat `order_status` sekaligus `payment_status` & `payment_method`.
- **`track_order.php`:**
  - Ambil order berdasarkan `GET ?order=...` milik user yang sedang login (atau izinkan admin melihat semua order).
  - Return detail status order, status pembayaran, metode bayar, dan item pesanan.

---

### 5.2 Admin Panel (`admin/*` — semua wajib `require_admin()`)

#### A. Overview Statistik (`admin/dashboard.php`)
Query agregasi nyata dari database (tidak hardcoded):
- **Total Penjualan (Omzet):** `SUM(total_amount)` untuk order dengan `order_status != 'Cancelled'`.
- **Estimasi Laba (Profit):** `SUM((oi.price - oi.cost_price) * oi.quantity) - SUM(o.discount_amount)` pada order non-cancelled.
- **Ringkasan Pesanan:** Total order + jumlah per status (`Pending`, `Processing`, `Shipped`, `Delivered`, `Cancelled`).
- **Alert Stok:** Jumlah produk `stock > 0 AND stock <= 5` (stok menipis) dan `stock = 0` (habis), plus daftar 5 produk teratas yang perlu restock.
- **Total Customer:** `COUNT(*)` dari `users WHERE role = 'customer'`.
- **5 Pesanan Terbaru:** Join `orders`, `users`, `payments`.

#### B. CRUD Produk (`admin/products.php`)
- **Read:** List semua produk join `categories`, dukung filter `GET ?category=` dan `GET ?search=`.
- **Create (`POST action=create`):** Validasi nama, kategori, `price >= 0`, `cost_price >= 0`, `stock >= 0`. Upload gambar opsional ke `img/`:
  - Validasi MIME type (`image/jpeg`, `image/png`, `image/webp`), ukuran maks 2MB, rename aman (`prod_<uniqid>.<ext>`).
- **Update (`POST action=update`):** Ubah data produk; jika tidak upload gambar baru, pertahankan gambar lama.
- **Delete (`POST action=delete`):** Cek apakah produk pernah dipakai di `order_items` atau `cart_items`. Jika ada referensi order historis, lakukan proteksi (hapus referensi cart dulu atau blokir delete dengan pesan ramah / soft-handling agar tidak error FK).

#### C. Manajemen Orders & Pembayaran (`admin/orders.php`)
- **Read:** List order join `users`, `addresses`, `payments` + subquery/group item per order. Dukung filter `GET ?status=`, `GET ?payment_status=`, dan `GET ?search=`.
- **Update (`POST`):**
  - Whitelist `order_status`: `Pending`, `Processing`, `Shipped`, `Delivered`, `Cancelled`.
  - Whitelist `payment_status`: `Pending`, `Paid`, `Failed`.
  - Jika `payment_status` berubah menjadi `Paid`, otomatis set `payment_date = CURRENT_TIMESTAMP` jika sebelumnya `NULL`.
  - Pastikan jika order diubah ke `Cancelled` dari status aktif, berikan kebijakan jelas (misal kembalikan stok produk secara transaksional).

#### D. Delivery / Logistics (`admin/logistics.php`)
- List pesanan dengan fokus alamat penerima (`recipient_name`, `phone`, `full_address`, `city`) + status pengiriman.
- Dukung aksi cepat `POST` untuk mengubah `order_status` (`Processing` → `Shipped` → `Delivered`) dengan CSRF & whitelist status.

#### E. Inventory (`admin/inventory.php` & `admin/update_stock.php`)
- **`admin/inventory.php`:** Prepared statement untuk list produk, dukung filter `GET ?filter=all|low|out` dan `GET ?search=`.
- **`admin/update_stock.php`:** `POST` + CSRF, validasi `product_id > 0` dan `stock >= 0`, update stok via prepared statement, set flash message sukses/error, redirect kembali ke `admin/inventory.php`.

#### F. Sales & Profit (`admin/sales_profit.php`)
- **Input `GET`:** `start_date` (`YYYY-MM-DD`), `end_date` (`YYYY-MM-DD`), default 30 hari terakhir atau semua data saat demo.
- **Query Laporan per Pesanan:**
  - Menghitung per order: `order_number`, `created_at`, `customer_name`, `order_status`, `payment_status`, `revenue` (`total_amount`), `cogs` (`SUM(oi.cost_price * oi.quantity)`), dan `profit` (`revenue - cogs`).
  - Kecualikan order `Cancelled` dari ringkasan total omzet & laba.
- **Ringkasan Total:** Total order, Total Omzet, Total HPP, Total Laba, Persentase Margin (`revenue > 0 ? (profit / revenue) * 100 : 0`).

#### G. Marketing — Promosi & Voucher (`admin/marketing.php`)
- **Promosi (`promotions`):** CRUD (`create`, `update`, `toggle_status`, `delete`), validasi `discount_type` (`percentage`/`fixed`), `discount_value > 0` (dan `<= 100` jika percentage), `end_date >= start_date`.
- **Voucher (`vouchers`):** CRUD (`create`, `update`, `toggle_status`, `delete`), validasi `voucher_code` unik & uppercase, `minimum_purchase >= 0`, `usage_limit` nullable/positif, `end_date >= start_date`.

#### H. Customer Management (`admin/customers.php`)
- **Read:** Query `users WHERE role = 'customer'` dengan `LEFT JOIN orders` untuk menghitung `total_orders` dan `total_spent` (non-cancelled). Dukung `GET ?search=` (nama/email/phone).
- **Detail Customer (`GET ?id=` atau inline):** Ambil daftar pesanan & alamat milik customer tersebut.

#### I. View Store Khusus Admin (`admin/store_preview.php`)
- Wajib `require_admin()`.
- Menampilkan katalog produk dengan query yang sama seperti `index.php` (termasuk search & kategori), tetapi tetap berada di konteks admin (tanpa mengacaukan session login admin dan tidak memaksa login sebagai customer).

---

## 6. Kontrak Data & Alur Demo Backend

### 6.1 Kontrak Variabel & Route Bersama Frontend Dev
- Seluruh halaman admin menggunakan route di bawah `admin/`:
  - `admin/dashboard.php`, `admin/products.php`, `admin/orders.php`, `admin/logistics.php`, `admin/inventory.php`, `admin/sales_profit.php`, `admin/marketing.php`, `admin/customers.php`, `admin/store_preview.php`.
- Semua endpoint `POST` menerima `csrf_token` dan mengembalikan redirect (`PRG pattern` — Post/Redirect/Get) disertai flash message agar tidak terjadi double submit saat refresh.

### 6.2 Urutan Prioritas Pengerjaan Backend

#### P0 — Kritis & Demo Blocker
- [ ] Bersihkan baris kosong sebelum `<?php` di seluruh file & buat `includes/` (`bootstrap.php`, `auth.php`, `csrf.php`, `flash.php`).
- [ ] Perbaiki bug scope `$item` & nomor order di `place_order.php` + validasi stok negatif di `admin/update_stock.php`.
- [ ] Aktifkan mesin pencarian (`?search=`) + prepared statement di `index.php`.
- [ ] Bangun backend lengkap `admin/products.php` (CRUD + upload gambar) dan `admin/orders.php` (order + payment status sync).
- [ ] Perbarui `database/db_sales_retail.sql` (kolom `cost_price`, `voucher_code`/`discount_amount`, sync status payment, seed promo & voucher).

#### P1 — Modul Tambahan Diskusi & Keamanan
- [ ] Backend statistik nyata `admin/dashboard.php` & laporan `admin/sales_profit.php`.
- [ ] Backend CRUD Voucher di `admin/marketing.php` + terapkan validasi voucher di `checkout.php` / `place_order.php`.
- [ ] Backend `admin/customers.php` & `admin/store_preview.php`.
- [ ] Hardening: `session_regenerate_id(true)` di `login.php`, batasi `forgot_password.php`, hapus `display_errors = 1`, env support di `config/database.php`.

#### P2 — Verifikasi End-to-End (Acceptance Criteria)
- [ ] Import `database/db_sales_retail.sql` ke database fresh berjalan tanpa error.
- [ ] Test **Alur Demo Customer:** Register → Login → Search & Filter → Add to Cart (2 produk berbeda) → Checkout (termasuk cek stok kedua produk terpotong akurat) → Order Success → My Orders & Track Order.
- [ ] Test **Alur Demo Admin:** Login Admin → Overview menampilkan metrik akurat → Add/Edit Produk → Update Stok (tolak negatif) → Ubah Status Order & Payment → Cek Customer Management → Cek Laporan Sales & Profit (filter tanggal) → Kelola Promo & Voucher → Cek Admin View Store.
- [ ] Zero PHP Fatal Error / Warning / Notice di seluruh alur demo.
