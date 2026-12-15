# Fashionia — Client Project (Nicole)

Aplikasi e-commerce fashion berbasis **PHP Native + MySQLi (MariaDB / XAMPP)** dengan pemisahan 3 lapis (`entry-point` → `app/controllers/` → `views/`) agar Frontend Dev dan Backend Dev (termasuk coding agent) dapat bekerja paralel **tanpa merge conflict**.

## Pembagian Kepemilikan File (Zero-Conflict Workflow)

- **PRD Frontend (Axel):** `docs/PRD_FRONTEND.md`
  - **Boleh edit:** `assets/`, `views/`, `img/logo-fashionia.svg`
- **PRD Backend:** `docs/PRD_BACKEND.md`
  - **Boleh edit:** `config/`, `database/`, `includes/`, `app/controllers/`, file aksi (`add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `place_order.php`, `logout.php`, `admin/update_stock.php`)
- **LOCKED (jangan diedit):** seluruh entry-point 3 baris (`*.php` halaman utama & `admin/*.php` halaman admin).

## Setup Lokal (XAMPP / Laragon)

1. Clone repo ke folder `htdocs/fashionia` (XAMPP) atau `www/fashionia` (Laragon):
   ```bash
   git clone https://github.com/maruwahalhendrick/fashionia-nicole.git fashionia
   ```
2. Jalankan **Apache** dan **MySQL/MariaDB**.
3. Buat database `db_sales_retail` di phpMyAdmin lalu import `database/db_sales_retail.sql`.
4. Sesuaikan koneksi di `config/database.php` bila perlu (mendukung env `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`; default `localhost` / `root` / kosong).
5. Akses `http://localhost/fashionia/`.
