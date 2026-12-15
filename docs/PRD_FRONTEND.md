# PRD — Frontend Developer: Fashionia E-Commerce

- **Project:** Fashionia (Client: Nicole)
- **Repo:** `https://github.com/maruwahalhendrick/fashionia-nicole`
- **Stack:** HTML5, CSS3 (modular eksternal, tanpa build step wajib), Vanilla JavaScript, PHP Native template view
- **Target:** Demo-ready MVP yang rapi di desktop & HP (mobile responsive), konsisten secara visual, dan siap dipakai untuk alur demo Customer & Admin.

---

## 1. Tujuan & Ruang Lingkup Frontend

Membenahi dan menyatukan seluruh tampilan **Customer Storefront** dan **Admin Panel** agar:
1. Punya identitas visual yang seragam (**logo marketplace Fashionia**, palet warna konsisten, tipografi & komponen UI konsisten — menghilangkan campuran warna burgundy, maroon, dan oranye Shopee yang sekarang masih tercampur).
2. Seluruh halaman **responsif di HP (360px–430px)** dan nyaman di desktop (1280px–1440px).
3. Mendukung penuh seluruh fitur hasil diskusi: pencarian produk, CRUD produk & inventory, order + payment + delivery, laporan Sales & Profit, Marketing (promosi + voucher), Customer Management, dan halaman View Store khusus Admin.
4. Memisahkan CSS & layout berulang ke file bersama (`assets/css/` dan `includes/`) agar minim merge conflict dengan Backend Dev.

---

## 2. Design System & Identitas Visual

### 2.1 Logo Marketplace
- Buat aset logo **Fashionia** (SVG ringan atau PNG transparan di `img/logo-fashionia.svg`) dan pasang konsisten di:
  - Header storefront (`index.php`, `product_details.php`, `cart.php`, `checkout.php`, `my_orders.php`, `track_order.php`)
  - Halaman autentikasi (`welcome.php`, `login.php`, `register.php`, `forgot_password.php`, `reset_password.php`)
  - Sidebar admin (`admin/*`)

### 2.2 Palet Warna Seragam *(Single Source of Truth via CSS Variables)*
Simpan di `assets/css/tokens.css` (di-import oleh `store.css` dan `admin.css`):
- **Primary Brand (Burgundy/Wine):** `#5b2438` (hover: `#743149`, dark: `#3d1725`)
- **Accent Rose / Soft Tint:** `#fdf5f5` (background lembut), `#f8dce3` (highlight halus)
- **Neutral Surface:** `#ffffff` (card), `#f6f6f8` (page background), `#e5e7eb` (border)
- **Text:** `#1f1b24` (utama), `#6b7280` (sekunder)
- **Status Badge:**
  - `Pending` / `Low Stock`: Amber (`#fef3c7` bg / `#92400e` text)
  - `Processing` / `Shipped`: Blue (`#dbeafe` bg / `#1e40af` text)
  - `Delivered` / `Paid` / `Active` / `In Stock`: Green (`#dcfce7` bg / `#166534` text)
  - `Cancelled` / `Failed` / `Out of Stock` / `Inactive`: Red (`#fee2e2` bg / `#991b1b` text)

> **Catatan:** Hapus warna oranye `#ee4d2d` yang saat ini masih ada di `my_orders.php`, `index.php` (harga & tombol search), dan ganti ke palet brand Fashionia di atas.

### 2.3 Struktur File Frontend yang Disepakati
```text
assets/
  css/
    tokens.css       # Variabel warna, radius, shadow, spacing, font
    store.css        # Styling seluruh halaman storefront & auth
    admin.css        # Styling layout sidebar, topbar, tabel, kartu metrik admin
  js/
    app.js           # Mobile nav/sidebar drawer, konfirmasi hapus, preview gambar upload, filter UI
includes/
  store_header.php   # Navbar storefront (logo, search bar, kategori, cart badge, user menu)
  store_footer.php   # Footer rapi & responsif (menggantikan footer.php lama yang CSS-nya rusak)
  admin_layout.php   # Wrapper Sidebar + Topbar Admin (pakai variabel $page_title, $active_menu, $show_search)
```

---

## 3. Spesifikasi Halaman — Customer / Storefront

### 3.1 Auth & Welcome (`welcome.php`, `login.php`, `register.php`, `forgot_password.php`, `reset_password.php`)
- Tampilkan logo Fashionia + banner yang rapi tanpa terpotong di HP.
- Form validasi HTML5 jelas, pesan error/sukses menggunakan komponen alert seragam (bukan `die()` teks polos).
- Mobile (`< 768px`): layout 2 kolom otomatis stack jadi 1 kolom dengan padding nyaman.

### 3.2 Beranda & Katalog (`index.php`)
- **Header:** Logo Fashionia, **search bar** (`GET /index.php?search=...` yang tetap mempertahankan nilai input saat dicari + tombol reset/clear), link `My Orders`, `Track Order`, `Shopping Cart` (dengan badge jumlah item), dan `Logout`.
- **Filter Kategori:** Pill/tab kategori (`All Products`, `Women`, `Men`, `Shoes`, `Bags`, `Accessories`) dengan **active state** yang jelas; bisa digabung dengan keyword pencarian (`?category=1&search=jacket`).
- **Promo / Voucher Banner Ringkas (opsional jika ada data aktif):** Strip info promo aktif dari tabel `promotions`.
- **Grid Produk:**
  - Desktop: 4 kolom; Tablet: 2–3 kolom; HP: 2 kolom (atau 1 kolom di `< 380px`).
  - Kartu produk: foto rasio seragam (`aspect-ratio: 4/5` atau `1/1`, `object-fit: cover`), nama produk, kategori/deskripsi singkat (maks 2 baris clamp), harga format `Rp xxx.xxx`, badge `Out of Stock` / `Low Stock` bila stok 0 atau ≤ 5.
  - **Empty State:** Pesan rapi + tombol "Lihat Semua Produk" jika pencarian tidak menemukan hasil.

### 3.3 Detail Produk (`product_details.php`)
- Layout 2 kolom (gambar besar + info produk) di desktop, stack 1 kolom di HP.
- Tampilkan nama, kategori, harga, deskripsi, indikator stok real-time.
- Form tambah ke keranjang (`POST add_to_cart.php`): input qty dibatasi `min="1"` dan `max="$stock"`.
- Jika `stock == 0`, tombol `Add to Cart` di-disable dengan label **"Stok Habis"**.

### 3.4 Keranjang (`cart.php`)
- Tabel/kartu item: thumbnail produk, nama, harga satuan, kontrol qty (`POST update_cart.php`), subtotal per item, tombol hapus dengan konfirmasi (`POST remove_from_cart.php`).
- Di layar HP: tampilkan item sebagai **card vertikal** (bukan tabel yang meluber ke samping).
- Ringkasan belanja (total item, total harga) + tombol CTA `Proceed to Checkout`.
- Notifikasi flash rapi untuk status `updated`, `removed`, atau `error=stock`.

### 3.5 Checkout (`checkout.php`) & Order Success (`order_success.php`)
- Layout 2 kolom di desktop (Form Pengiriman & Pembayaran di kiri, Ringkasan Pesanan di kanan), 1 kolom di HP.
- Field pengiriman: `recipient_name`, `phone`, `full_address`, `city`.
- **Pilihan Pembayaran Simulasi** (radio card interaktif + keterangan singkat tiap metode):
  - `COD` (Bayar di Tempat)
  - `Bank Transfer` (Simulasi Transfer Bank — tampilkan instruksi rekening simulasi)
  - `E-Wallet` (Simulasi QRIS / E-Wallet)
- **Input Kode Voucher (opsional):** input `voucher_code` + tombol terapkan / tampilan potongan diskon & total akhir (jika backend mendukung validasi voucher).
- **`order_success.php`:** Tampilkan nomor pesanan (`FASH...`), ringkasan metode pembayaran & total, tombol langsung ke `Track Order` dan `My Orders`.

### 3.6 Pesanan Saya (`my_orders.php`) & Pelacakan (`track_order.php`)
- **`my_orders.php`:** Daftar kartu order dengan nomor order, tanggal, **badge status pesanan** + **badge status pembayaran**, daftar item, total, dan tombol `Track Order`. Perbaiki HTML closing tag `</div>` ganda yang ada di file lama.
- **`track_order.php`:**
  - Form pencarian manual berdasarkan nomor order (`GET ?order=...`) agar bisa melacak order kapan saja.
  - **Progress Stepper Visual:** `Pending` → `Processing` → `Shipped` → `Delivered` (atau state `Cancelled`) + tampilkan status pembayaran & ringkasan item.

---

## 4. Spesifikasi Halaman — Admin Panel

### 4.1 Kerangka Navigasi Admin (`includes/admin_layout.php`)
- **Sidebar (Desktop fixed, Mobile slide-over drawer dengan tombol hamburger):**
  1. **Overview** → `admin/dashboard.php`
  2. **Products** → `admin/products.php`
  3. **Orders** → `admin/orders.php`
  4. **Delivery** → `admin/logistics.php`
  5. **Inventory** → `admin/inventory.php`
  6. **Sales & Profit** → `admin/sales_profit.php`
  7. **Marketing** → `admin/marketing.php`
  8. **Customers** → `admin/customers.php`
  9. *(Divider)*
  10. **View Store (Admin Preview)** → `admin/store_preview.php`
  11. **Logout** → `../logout.php`
- **Topbar:**
  - Kiri: Tombol drawer (mobile) + **Judul Halaman** aktif
  - Tengah: **Input Pencarian / Filter cepat** (kontekstual per halaman, mis. cari produk/order/customer)
  - Kanan: **Info Akun Admin** (nama admin + badge `Admin`)

### 4.2 Overview (`admin/dashboard.php`)
- **4–5 KPI Summary Cards** (angka dinamis dari Backend):
  - Total Penjualan / Omzet (`Rp ...`)
  - Estimasi Laba / Profit (`Rp ...`)
  - Total Pesanan (breakdown singkat: Pending / Shipped / Delivered)
  - Stok Menipis & Habis (alert badge dengan link cepat ke `Inventory`)
  - Total Customer Terdaftar
- **Ringkasan Cepat di bawah KPI:**
  - Tabel mini **5 Pesanan Terbaru** (dengan link "Lihat Semua Orders")
  - Daftar mini **Produk Stok Menipis / Habis** (dengan link cepat "Update Stok")
  - Grafik sederhana tren penjualan harian/bulanan *(boleh CSS bar chart ringan atau Chart.js lokal/CDN dengan fallback tabel agar tetap aman saat demo offline)*.

### 4.3 Products (`admin/products.php`)
- **Daftar Produk:** Tabel responsif berisi thumbnail gambar, nama produk, kategori, harga jual, harga modal (`cost_price`), stok (dengan badge), dan tombol aksi (**Edit** & **Hapus**).
- **Form Add / Edit Produk** (modal atau panel form di atas/samping):
  - Field: `product_name`, `category_id`, `description`, `price`, `cost_price`, `stock`, upload `image` (dengan live preview gambar di JS sebelum submit).
- Filter kategori & pencarian produk terhubung ke topbar.

### 4.4 Orders (`admin/orders.php`)
- **Daftar Pesanan:** Nomor order, tanggal, nama customer, total, **Status Pembayaran** (`Pending` / `Paid` / `Failed`), **Status Pesanan/Pengiriman** (`Pending` / `Processing` / `Shipped` / `Delivered` / `Cancelled`).
- **Aksi per Baris:** Dropdown ubah status pesanan & status pembayaran + tombol simpan, serta tombol **Lihat Detail** (modal/expandable row berisi daftar item produk & alamat penerima).
- Filter berdasarkan status order & pencarian nomor order / nama customer.

### 4.5 Delivery / Logistics (`admin/logistics.php`)
- Fokus pada alur pengiriman: nomor order, customer, penerima, telepon, alamat lengkap + kota, tanggal order, status pengiriman (`Pending` / `Processing` / `Shipped` / `Delivered`), serta tombol/dropdown cepat update status kirim.

### 4.6 Inventory (`admin/inventory.php`)
- Ringkasan 3 kartu: Total SKU, Stok Menipis (`1–5`), Stok Habis (`0`).
- Filter tab: `Semua` | `Stok Menipis` | `Stok Habis`.
- Tabel produk dengan inline form update stok (`min="0"`, tidak boleh negatif) + tombol cepat `+5` / `-1` opsional di JS sebelum submit ke `admin/update_stock.php`.

### 4.7 Sales & Profit (`admin/sales_profit.php`)
- **Filter Tanggal:** `start_date`, `end_date` + preset tombol cepat (Hari Ini, 7 Hari, 30 Hari, Semua).
- **Kartu Ringkasan Periode Terpilih:** Total Transaksi, Total Penjualan (Omzet), Total Modal (HPP), Total Laba Bersih, Margin (%).
- **Tabel Laporan per Pesanan:** Tanggal, Nomor Order, Customer, Status Pembayaran, Omzet, HPP, Laba.
- Tombol **Cetak Laporan (`window.print()`)** dengan `@media print` CSS rapi (menyembunyikan sidebar & filter saat dicetak/save PDF).

### 4.8 Marketing (`admin/marketing.php`)
- **2 Tab / Section jelas:**
  1. **Promosi (`promotions`):** Form tambah/edit/toggle status promosi (`promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`) + daftar promosi.
  2. **Voucher (`vouchers`):** Form tambah/edit/toggle status voucher (`voucher_code`, `description`, `discount_type`, `discount_value`, `minimum_purchase`, `start_date`, `end_date`, `usage_limit`, `status`) + daftar voucher dengan badge status & kode mudah dibaca.

### 4.9 Customer Management (`admin/customers.php`)
- **Daftar Customer:** Nama lengkap, email, nomor HP, tanggal daftar, jumlah pesanan, total belanja (`Rp ...`).
- **Detail Customer (expand/modal):** Daftar riwayat pesanan & alamat milik customer tersebut.
- Pencarian berdasarkan nama/email melalui topbar.

### 4.10 Halaman View Store Khusus Admin (`admin/store_preview.php`)
- Menampilkan tampilan katalog storefront Fashionia dalam **mode pratinjau admin**:
  - Sticky bar khusus di paling atas: **"Mode Pratinjau Admin — Anda sedang melihat tampilan toko sebagai pengelola"** + tombol **"Kembali ke Admin Dashboard"** & toggle preview `Desktop / Mobile` opsional.
  - Tidak mengubah sesi admin dan memperjelas perbedaan antara melihat toko sebagai admin vs belanja sebagai customer.

---

## 5. Kontrak Integrasi dengan Backend Dev

1. **Setiap form `POST` wajib menyertakan field CSRF:**
   ```html
   <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
   ```
2. **Escape Output:** Semua output dinamis dari DB wajib memakai `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
3. **Tidak ada baris kosong sebelum `<?php`** di baris 1 file mana pun (mencegah error `headers already sent`).
4. **Standardisasi Flash Message:** Gunakan helper `render_flash()` dari Backend/Shared include untuk menampilkan alert `success` / `error` secara seragam di semua halaman.
5. **Tabel responsif:** Setiap `<table>` dibungkus `<div class="table-responsive">` (`overflow-x: auto`) agar tidak memecah layout di layar HP.

---

## 6. Urutan Prioritas & Checklist Demo Frontend

### P0 — Fondasi & Demo Blocker
- [ ] Buat `assets/css/tokens.css`, `store.css`, `admin.css` + logo Fashionia.
- [ ] Buat `includes/store_header.php`, `includes/store_footer.php`, `includes/admin_layout.php` (dengan sidebar lengkap + topbar + mobile drawer).
- [ ] Bangun UI lengkap `admin/products.php` (daftar + Add/Edit) dan `admin/orders.php` (daftar + status bayar & kirim + detail).
- [ ] Rapikan `index.php` (search bar aktif, kategori, responsif HP) & `product_details.php`, `cart.php`, `checkout.php`, `my_orders.php`, `track_order.php`.

### P1 — Fitur Tambahan Diskusi
- [ ] UI `admin/dashboard.php` (KPI penjualan, laba, pesanan, stok menipis).
- [ ] UI `admin/sales_profit.php` (filter tanggal, kartu ringkasan, tabel per pesanan, print-ready).
- [ ] UI `admin/marketing.php` (tab Promosi + Voucher).
- [ ] UI `admin/customers.php` & `admin/store_preview.php`.
- [ ] Rapikan `admin/inventory.php` & `admin/logistics.php` mengikuti `admin_layout.php`.

### P2 — Polish & QA Visual
- [ ] Uji responsivitas di viewport `390x844` (HP) dan `1440x900` (Desktop) untuk seluruh halaman.
- [ ] Jalankan dry-run **Alur Demo Customer**: `Register → Login → Cari/Pilih Produk → Cart → Checkout → Order Success → My Orders & Track Order`.
- [ ] Jalankan dry-run **Alur Demo Admin**: `Login Admin → Overview → Tambah/Edit Produk → Update Stok Inventory → Ubah Status Order/Payment → Cek Customer → Cek Laporan Sales & Profit → View Store Preview`.
