# PRD — Frontend Developer: Fashionia E-Commerce

- **Project:** Fashionia (Client: Nicole)
- **Repo:** `https://github.com/maruwahalhendrick/fashionia-nicole`
- **Owner:** Axel (Frontend Dev / Frontend Coding Agent)
- **Stack:** HTML5, CSS3 modular (`assets/css/`), Vanilla JS (`assets/js/`), PHP View Templates (`views/`)

---

## 0. ATURAN KEPEMILIKAN FILE (WAJIB — ZERO-CONFLICT CONTRACT)

Project ini dikerjakan **secara paralel oleh 2 developer/coding agent** (Frontend & Backend). Arsitektur sudah dipisah menjadi **3 lapis** (`entry-point` → `app/controllers/` → `views/`).

### BOLEH DIEDIT OLEH FRONTEND DEV / AGENT
- `assets/css/*` (`tokens.css`, `store.css`, `admin.css`, dan file CSS tambahan)
- `assets/js/*` (`app.js` dan script UI tambahan)
- `img/logo-fashionia.svg` (atau aset logo/ikon UI baru)
- `views/layouts/*` (`store_header.php`, `store_footer.php`, `admin_layout.php`)
- `views/store/*.view.php` (seluruh 12 template storefront & auth)
- `views/admin/*.view.php` (seluruh 9 template admin panel)

### DILARANG DIEDIT OLEH FRONTEND DEV / AGENT
- **SEMUA entry-point root & admin** (`index.php`, `welcome.php`, `login.php`, `register.php`, `forgot_password.php`, `reset_password.php`, `product_details.php`, `cart.php`, `checkout.php`, `order_success.php`, `my_orders.php`, `track_order.php`, `admin/dashboard.php`, `admin/products.php`, `admin/orders.php`, `admin/logistics.php`, `admin/inventory.php`, `admin/sales_profit.php`, `admin/marketing.php`, `admin/customers.php`, `admin/store_preview.php`, `admin_orders.php`, `footer.php`) — *file ini LOCKED!*
- `app/controllers/**` (milik Backend)
- `includes/**` (milik Backend)
- `config/**` & `database/**` (milik Backend)
- File aksi mutasi (`logout.php`, `add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `place_order.php`, `admin/update_stock.php`)
- **Dilarang menulis query SQL (`mysqli_*`) di dalam `views/`!** Semua data sudah disediakan di variabel `$data`.

---

## 1. Tujuan & Ruang Lingkup Frontend

1. Menyatukan identitas visual Fashionia (**logo marketplace**, palet warna burgundy/wine seragam, tipografi rapi — tidak ada lagi campuran oranye Shopee `#ee4d2d`).
2. Membuat seluruh halaman **Storefront** dan **Admin Panel** responsif di **HP (360px–430px)** dan rapi di **Desktop (1280px–1440px)**.
3. Menyajikan UI lengkap untuk seluruh fitur diskusi: pencarian produk, katalog & kategori, detail produk, keranjang, checkout (simulasi COD/Transfer/E-Wallet + voucher), pelacakan pesanan, Admin Overview (statistik & metrik), CRUD Products, Orders (bayar + kirim), Delivery, Inventory, Sales & Profit (filter tanggal + cetak), Marketing (Promosi + Voucher), Customer Management, dan View Store khusus Admin.

---

## 2. Helper PHP yang Tersedia di Semua View

Semua file `views/**/*.view.php` otomatis punya akses ke helper berikut (dari `includes/bootstrap.php`):
- `e(?string $val): string` — wajib dipakai untuk semua output dinamis (anti-XSS).
- `format_rupiah($amount): string` — format `Rp 250.000`.
- `csrf_field(): string` — mencetak `<input type="hidden" name="csrf_token" ...>`. **WAJIB ada di setiap `<form method="POST">`**.
- `current_user(): ?array` — `['user_id' => int, 'full_name' => string, 'role' => 'customer'|'admin']`.
- `get_flashes(): array` — list `[['type' => 'success'|'error', 'message' => string]]` (juga tersedia di `$data['flashes']`).

---

## 3. Design System & Branding

### 3.1 Logo Marketplace
- Buat `img/logo-fashionia.svg` (clean wordmark + monogram fashion) dan tampilkan konsisten di:
  - `views/layouts/store_header.php`
  - `views/store/welcome.view.php`, `login.view.php`, `register.view.php`, `forgot_password.view.php`, `reset_password.view.php`
  - `views/layouts/admin_layout.php` (sidebar header)
  - `views/admin/store_preview.view.php`

### 3.2 Palet Warna (`assets/css/tokens.css`)
- **Primary Brand:** `#5b2438` (hover `#743149`, dark `#3d1725`)
- **Soft Tint:** `#fdf5f5`, highlight `#f8dce3`
- **Surface / BG:** `#ffffff` / `#f6f6f8`, border `#e5e7eb`, text `#1f1b24`, muted `#6b7280`
- **Status Badges:**
  - `Pending` / `Low Stock`: amber (`#fef3c7` / `#92400e`)
  - `Processing` / `Shipped`: blue (`#dbeafe` / `#1e40af`)
  - `Delivered` / `Paid` / `Active`: green (`#dcfce7` / `#166534`)
  - `Cancelled` / `Failed` / `Out of Stock` / `Inactive`: red (`#fee2e2` / `#991b1b`)

---

## 4. Kontrak `$data` & Spesifikasi View — Customer Storefront (`views/store/`)

> Selalu gunakan fallback aman (`$data['key'] ?? []`) agar view tetap rapi meski data kosong.

| View File | Route URL | Struktur `$data` dari Backend | Kontrak Form / Aksi & Fokus UI |
|---|---|---|---|
| `welcome.view.php` | `welcome.php` | `user`, `flashes` | Hero banner `img/fashionia_welcome_banner.png`, logo, CTA `login.php` & `register.php`, responsif HP |
| `login.view.php` | `login.php` | `error`, `old['email']`, `flashes` | `POST login.php`: `csrf_token`, `email`, `password`; link `register.php` & `forgot_password.php` |
| `register.view.php` | `register.php` | `error`, `success`, `old['full_name','email','phone']`, `flashes` | `POST register.php`: `csrf_token`, `full_name`, `email`, `phone`, `password` |
| `forgot_password.view.php` | `forgot_password.php` | `message`, `error`, `reset_link`, `flashes` | `POST forgot_password.php`: `csrf_token`, `email` *(+ optional `phone` jika diaktifkan BE)* |
| `reset_password.view.php` | `reset_password.php` | `valid_token` (bool), `error`, `success`, `flashes` | `POST ""`: `csrf_token`, `password`, `confirm_password` |
| `index.view.php` | `index.php` | `categories[]`, `products[]`, `promotions[]`, `cart_count`, `filters['category','search']`, `flashes` | Search bar `GET index.php?search=...`, kategori pill `?category=...`, grid 4 kolom (desktop) / 2 kolom (HP), badge stok habis/menipis, empty state |
| `product_details.view.php` | `product_details.php?id=` | `product` (`product_id, product_name, category_name, description, price, stock, image` \| `null`), `flashes` | `POST add_to_cart.php`: `csrf_token`, `product_id`, `quantity`; disable tombol jika `stock <= 0` |
| `cart.view.php` | `cart.php` | `items[]` (`cart_item_id, product_id, product_name, price, image, stock, quantity, line_total`), `subtotal`, `cart_count`, `flashes` | `POST update_cart.php` (`cart_item_id`, `quantity`), `POST remove_from_cart.php` (`cart_item_id`), tombol `checkout.php`; card view di HP |
| `checkout.view.php` | `checkout.php` | `items[]`, `subtotal`, `payment_methods[]`, `flashes` | `POST place_order.php`: `csrf_token`, `recipient_name`, `phone`, `full_address`, `city`, `payment_method` (`COD`/`Bank Transfer`/`E-Wallet` radio cards + info simulasi), `voucher_code` (opsional) |
| `order_success.view.php` | `order_success.php?order=` | `order` (`order_number, total_amount, order_status, payment_method, payment_status, created_at` \| `null`), `flashes` | Kartu konfirmasi sukses, link `track_order.php?order=...` & `my_orders.php` |
| `my_orders.view.php` | `my_orders.php` | `orders[]` (`order_id, order_number, total_amount, order_status, payment_method, payment_status, created_at, items[]`), `flashes` | Kartu riwayat pesanan + badge status kirim & status bayar + link `track_order.php?order=...` |
| `track_order.view.php` | `track_order.php?order=` | `query_order`, `order` (\| `null`), `steps` (`['Pending','Processing','Shipped','Delivered']`), `flashes` | Form `GET track_order.php?order=...` + progress stepper visual 4 tahap + status pembayaran |

---

## 5. Kontrak `$data` & Spesifikasi View — Admin Panel (`views/admin/`)

### 5.1 Kerangka Layout (`views/layouts/admin_layout.php`)
- **Sidebar:** `Overview` (`dashboard.php`) | `Products` (`products.php`) | `Orders` (`orders.php`) | `Delivery` (`logistics.php`) | `Inventory` (`inventory.php`) | `Sales & Profit` (`sales_profit.php`) | `Marketing` (`marketing.php`) | `Customers` (`customers.php`) | divider | `View Store` (`store_preview.php`) | `Logout` (`../logout.php`).
- **Mobile:** Sidebar jadi slide-over drawer dengan tombol hamburger di topbar.
- **Topbar:** Judul halaman (`$pageTitle`) | Pencarian/filter kontekstual (`$searchAction`) | Nama & badge akun admin (`current_user()`).

### 5.2 Daftar View Admin & Kontrak Data

| View File | Route URL | Struktur `$data` dari Backend | Kontrak Form / Aksi & Fokus UI |
|---|---|---|---|
| `dashboard.view.php` | `admin/dashboard.php` | `stats` (`total_sales, total_profit, total_orders, low_stock_count, out_of_stock_count, total_customers`), `recent_orders[]`, `low_stock_products[]`, `flashes` | KPI cards statistik penjualan, laba, pesanan, stok menipis, customer; tabel mini 5 order terbaru & produk perlu restock; chart sederhana opsional (harus jalan offline) |
| `products.view.php` | `admin/products.php` | `products[]` (`product_id, category_id, category_name, product_name, description, price, cost_price, stock, image`), `categories[]`, `editing_product` (\| `null`), `filters['search','category']`, `flashes` | Form `POST products.php` (`enctype="multipart/form-data"`): `csrf_token`, `action` (`create`/`update`/`delete`), `product_id`, `product_name`, `category_id`, `price`, `cost_price`, `stock`, `description`, `image` (+ preview gambar JS); tabel daftar + tombol Edit (`?edit=id`) & Hapus |
| `orders.view.php` | `admin/orders.php` | `orders[]` (`order_id, order_number, total_amount, order_status, created_at, full_name, email, recipient_name, phone, full_address, city, payment_method, payment_status, items[]`), `order_statuses[]`, `payment_statuses[]`, `filters['search','status']`, `flashes` | Filter status `GET orders.php?status=...`; form update `POST orders.php`: `csrf_token`, `order_id`, `order_status`, `payment_status`; expandable/modal detail item & alamat |
| `logistics.view.php` | `admin/logistics.php` | `deliveries[]` (`order_id, order_number, total_amount, order_status, created_at, full_name, recipient_name, phone, full_address, city`), `filters['search']`, `flashes` | Tabel pengiriman + alamat lengkap + tombol/dropdown update status kirim (`POST logistics.php` atau `orders.php`: `csrf_token`, `order_id`, `order_status`) |
| `inventory.view.php` | `admin/inventory.php` | `products[]`, `summary` (`total_sku, low_stock, out_of_stock`), `filters['filter','search']`, `flashes` | Filter tab `all`/`low`/`out`, kartu ringkasan stok, inline form `POST update_stock.php`: `csrf_token`, `product_id`, `stock` (`min="0"`) |
| `sales_profit.view.php` | `admin/sales_profit.php` | `rows[]` (`order_id, order_number, created_at, customer_name, order_status, payment_status, revenue, cogs, profit`), `summary` (`total_orders, total_revenue, total_cogs, total_profit, margin_percent`), `filters['start_date','end_date']`, `flashes` | Filter `GET sales_profit.php?start_date=...&end_date=...`, tombol preset periode, 4 KPI ringkasan, tabel per pesanan, tombol `window.print()` dengan `@media print` bersih |
| `marketing.view.php` | `admin/marketing.php` | `promotions[]`, `vouchers[]`, `flashes` | 2 bagian/tab: **Promosi** (`POST marketing.php`: `add_promotion`, `promotion_name`, `discount_type`, `discount_value`, `start_date`, `end_date`, `description`) & **Voucher** (`add_voucher`, `voucher_code`, `discount_type`, `discount_value`, `minimum_purchase`, `usage_limit`, `start_date`, `end_date`, `description`) + tombol toggle status/hapus |
| `customers.view.php` | `admin/customers.php` | `customers[]` (`user_id, full_name, email, phone, created_at, total_orders, total_spent`), `selected_customer` (opsional), `flashes` | Tabel daftar customer + total order & belanja + pencarian topbar |
| `store_preview.view.php` | `admin/store_preview.php` | `categories[]`, `products[]`, `filters['category','search']`, `flashes` | Sticky bar **"Mode Pratinjau Admin"** + tombol kembali ke `dashboard.php` + preview katalog toko responsif (opsional toggle Desktop/Mobile frame) |

---

## 6. Urutan Prioritas & Checklist Demo Frontend

### P0 — Fondasi & UI Inti
- [ ] Buat logo `img/logo-fashionia.svg` dan poles `assets/css/tokens.css`, `store.css`, `admin.css`, `assets/js/app.js`.
- [ ] Poles `views/layouts/store_header.php`, `store_footer.php`, dan `admin_layout.php` (termasuk mobile drawer).
- [ ] Poles seluruh halaman alur **Demo Customer**: `welcome`, `register`, `login`, `index` (search + kategori + grid mobile 2 kolom), `product_details`, `cart`, `checkout` (kartu pembayaran simulasi + voucher), `order_success`, `my_orders`, `track_order` (stepper).

### P1 — UI Admin Lengkap
- [ ] Poles `views/admin/dashboard.view.php` (KPI + mini tabel + visual statistik).
- [ ] Poles `views/admin/products.view.php` (form Add/Edit + preview gambar + tabel rapi).
- [ ] Poles `views/admin/orders.view.php` & `logistics.view.php` (status bayar & kirim + detail item).
- [ ] Poles `views/admin/inventory.view.php`, `sales_profit.view.php` (print-ready), `marketing.view.php` (Promosi & Voucher), `customers.view.php`, `store_preview.view.php`.

### P2 — QA Responsif & Alur Demo
- [ ] Uji semua halaman di viewport HP (`390x844`) & Desktop (`1440x900`) — tidak ada horizontal overflow.
- [ ] Uji **Alur Demo Customer:** Daftar → Login → Cari/Pilih Produk → Cart → Checkout → Lihat & Lacak Pesanan.
- [ ] Uji **Alur Demo Admin:** Overview → Kelola Produk/Stok → Cek Pesanan & Customer → Cek Laporan Sales & Profit → Marketing → View Store Preview.
