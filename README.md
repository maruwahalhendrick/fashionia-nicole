# Fashionia — Client Project (Nicole)

Aplikasi e-commerce fashion berbasis **PHP Native + MySQLi (MariaDB / XAMPP)**.
Repository ini berisi baseline source code asli dari klien beserta dump database dan rencana perbaikan untuk dikerjakan secara kolaboratif.

## Struktur Folder

- `/` — Halaman customer (katalog, detail produk, cart, checkout, order history, tracking, auth) & `admin_orders.php`
- `admin/` — Panel admin (`dashboard.php`, `inventory.php`, `logistics.php`, `marketing.php`, `products.php`, `orders.php`, `update_stock.php`)
- `config/` — Konfigurasi koneksi database (`database.php`)
- `img/` — Aset gambar produk & banner
- `database/db_sales_retail.sql` — Dump database MariaDB (14 tabel + data awal)
- `docs/FASHIONIA_THESIS_PLAN.md` — Rencana pengembangan & checklist perbaikan

## Setup Lokal (XAMPP)

1. Clone repo ini ke folder `htdocs` XAMPP (misal `htdocs/fashionia`):
   ```bash
   git clone https://github.com/maruwahalhendrick/fashionia-nicole.git fashionia
   ```
2. Jalankan **Apache** dan **MySQL/MariaDB** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database baru bernama **`db_sales_retail`**.
4. Import file `database/db_sales_retail.sql` ke database `db_sales_retail`.
5. Sesuaikan kredensial di `config/database.php` jika diperlukan (default: host `localhost`, user `root`, password kosong).
6. Akses di browser: `http://localhost/fashionia/`

## Catatan Baseline (Perlu Dibenahi Bersama)

- `admin/orders.php` masih kosong (`0 bytes`); menu admin saat ini diarahkan ke `admin_orders.php`.
- `admin/products.php` hanya berisi handler `POST` tanpa form HTML / daftar produk.
- Beberapa file PHP memiliki baris kosong sebelum tag `<?php` (berisiko `headers already sent` jika `output_buffering` off).
- Detail temuan keamanan, bug transaksi (`place_order.php`), dan roadmap lengkap tersedia di `docs/FASHIONIA_THESIS_PLAN.md`.
