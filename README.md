# Fashionia — Fashion E-Commerce Application

Fashionia is a web-based fashion store built with **native PHP 8 + MySQLi (MariaDB / XAMPP)**. It provides a complete customer storefront and an admin panel in a three-layer structure: page entry → controller → view.

## Features

### Customer storefront
- Public catalog: guests can browse the home page and product detail pages without login
- Home page with hero banner, search bar, category sections, and product grid (35 products across Women, Men, Shoes, Bags, and Accessories)
- Gender shortcuts (All/Women/Men), catalog sorting (newest, lowest price, highest price, best seller), filter drawer (size, color, price range) with active chips and reset, color swatches, wishlist saved in the browser, and sold counts from non-cancelled orders
- Product detail page with **per-size prices and stock** (clothing S–XL, shoes EU 38–42, bags One Size/Medium, accessories One Size), color choices, quantity selector, image gallery, size guide, similar products, wishlist, copy link, pre-filled WhatsApp share, low-stock label, and sticky mobile add-to-cart bar; sizes with 0 stock are disabled, the first in-stock size is selected, and the quantity limit follows the selected size
- Discounts from active promotions shown on the homepage with the crossed original price and the sale price; promotions can target selected products or all products
- Mock payment details: virtual account/bank account for Bank Transfer and a simulated QRIS QR code for E-Wallet
- Shopping cart with product thumbnails, quantity stepper (−/+ buttons), quantity update (quantity is checked against stock of the selected size, and all items are checked by default for checkout), and item removal (login required)
- Partial cart checkout: select only the items to order
- Checkout with product thumbnails, inline field validation, delivery address, static shipping options (store pickup free; SiCepat/JNE/J&T flat rates), payment method selection (COD, Bank Transfer, E-Wallet — simulated for local demo), and voucher cards/codes shown only at checkout (login required); voucher validation runs inside the order transaction
- Order success page (total breakdown + optional payment proof upload for bank transfer/e-wallet), order history, and order tracking with progress stepper, timestamps, status timeline, shipping info/tracking number; guests can track with order number + order phone
- Register, login, logout, and password reset flow; a new account is sent to the customer login page after registration
- Bilingual interface with English as the primary/default language and Indonesian as the secondary language, with an EN/ID toggle on storefront and admin pages

### Admin panel
- Separate admin login page at `/admin/login.php`; admin and customer logins are not shared
- Full interface in English and Indonesian (same EN/ID toggle; English is the default)
- **Overview:** sales, profit, orders, low-stock, and customer metrics; recent orders; restock list
- **Products:** add, edit, delete, thumbnail list, main image upload plus multiple extra gallery images with new-image preview (JPEG/PNG/WebP, max 2 MB), delete each gallery image individually, size prices and **size stock** (free size labels are kept when editing; total product stock is the sum of size stock), and color options
- **Orders:** search and filter, item details, delivery address, shipping method, payment proof preview, courier + tracking number, status history log, payment and order status updates, automatic restock when an order is cancelled
- **Delivery:** shipping status updates (Processing, Shipped, Delivered)
- **Inventory:** stock summary, low/out-of-stock filters, quick stock update with negative stock blocked; products with size variants show an **Edit Size Stock** link to the product edit page and reject direct stock updates
- **Sales & Profit:** date-range filter, revenue, cost of goods (HPP), profit, margin, per-order table, and print view (paid, non-cancelled orders only)
- **Marketing:** create, toggle, and delete promotions (all products or a specific product) and vouchers
- **Customers:** customer list with total orders and spending
- **View Store:** storefront preview while logged in as admin

### Security
- CSRF token on every form submission
- Prepared statements for database queries
- Password hashing with `password_hash()` and `password_verify()`
- Session regeneration after login; `HttpOnly` and `SameSite=Lax` session cookies
- Role checks for customer and admin pages
- Output escaping with `e()` to prevent XSS
- On-screen PHP errors disabled by default (`APP_DEBUG=1` enables them for development); raw database connection errors are logged on the server and replaced with a generic message
- Product upload validation by real file type and size

## Technology Stack

- PHP 8.2+ (native, `mysqli`)
- MariaDB 10.4+ / MySQL (included in XAMPP)
- HTML5, CSS3 (modular), Vanilla JavaScript
- Git

## Project Structure

```
fashionia/
├── index.php, login.php, ...      # Page entry points (load a controller)
├── admin/                         # Admin entry points and action handlers
├── app/controllers/               # Page logic (storefront, auth, admin)
├── views/                         # Page templates and layouts
├── assets/css/, assets/js/        # Design tokens, store CSS, admin CSS, UI scripts
├── config/                        # Database connection and app settings
├── includes/                      # Bootstrap, auth, CSRF, flash, formatting, cart, voucher, pricing, payment helpers
├── database/                      # SQL dump (v9), migration scripts v2–v9
├── docs/                          # User guide PDF
├── img/                           # Product images and logo
├── tools/                         # Automated verification scripts
└── README.md
```

### Languages and login pages

- UI text is translated in `includes/translations.php`; helpers live in `includes/i18n.php` (`t()`, `language_switcher()`).
- Default (native) language is English (`en`); Indonesian (`id`) is the secondary language. Use the EN/ID toggle or add `?lang=en` / `?lang=id`; the choice is saved in the session.
- Customer login: `login.php`. Admin login: `admin/login.php`. Each page rejects the other role with a generic message.

### Architecture

- **Entry points** (`*.php`, `admin/*.php`) only load the matching controller.
- **Controllers** (`app/controllers/`) contain page logic and database access.
- **Views** (`views/`, `assets/`, `img/`) contain presentation only; views do not run SQL queries.

## Getting Started on XAMPP

1. Put this project folder inside `C:\xampp\htdocs\fashionia` (or clone it there).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel. (XAMPP's "MySQL" module runs MariaDB.)
3. Open `http://localhost/phpmyadmin`.
4. Prepare the database:
   - **Fresh database:** create a database named `db_sales_retail` (collation `utf8mb4_general_ci`), open the **Import** tab, and import `database/db_sales_retail.sql`.
   - **Existing database with data to keep:** back up first (Export), then import `database/migration_v2.sql`, `database/migration_v3.sql`, `database/migration_v4.sql`, `database/migration_v5.sql`, `database/migration_v6.sql`, `database/migration_v7.sql`, `database/migration_v8.sql`, and `database/migration_v9.sql` into `db_sales_retail`. Do not import the full dump over existing data.
   - `migration_v8.sql` translates the seeded product, promotion, and voucher descriptions to English (the primary catalog language). `migration_v9.sql` adds per-size stock (`product_variants.stock`) and fills it from the current product stock.
5. Check `config/database.php`. Default XAMPP settings are `localhost`, user `root`, empty password, database `db_sales_retail`. Environment variables `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` can override them.
6. Open `http://localhost/fashionia/`.

### Demo vouchers (seeded in the database)
- `WELCOME10` — 10% off, minimum purchase Rp 150.000
- `HEMAT25K` — Rp 25.000 off, minimum purchase Rp 200.000

Valid from 1 December 2026 to 31 December 2027.

## Automated Verification

The project includes an end-to-end verification script that starts a local PHP server against a test database built from `database/db_sales_retail.sql` and checks customer and admin flows.

```bash
python3 tools/verify.py
```

Expected result: **100 checks, 0 failed**, with zero PHP errors in the server log.

The script runs on Linux/CLI and uses `tools/shim.php` (an SQLite compatibility layer) when PHP's `mysqli` extension is not available. On XAMPP/MariaDB, do a short manual smoke test: browse the catalog as a guest (English by default), register/login, toggle EN/ID, search a product, pick a size and color, add two different products to the cart (items are checked by default), checkout with `WELCOME10`, confirm the size stock and total product stock decrease, login at `admin/login.php`, edit a product's size stock, confirm the inventory page links to product edit for variant products, and open all admin pages without errors.

## Documentation

- `DOCUMENTATION.md` — detailed project documentation (English, primary)
- `DOKUMENTASI_PROJECT.md` — detailed project documentation (Indonesian, secondary)
- `docs/Fashionia_Project_Update_and_User_Guide_EN.pdf` — plain-language project update and user guide (English)
- `README.md` — setup, features, and verification guide (English)

## License / Usage

Academic project — Fashionia E-Commerce.
