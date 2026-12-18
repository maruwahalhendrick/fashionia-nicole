# Fashionia Project Documentation

This document describes the **Fashionia** project, a fashion e-commerce application built with native PHP and MySQL/MariaDB. It covers the purpose, architecture, folder structure, database, features, business rules, user flows, security, setup, and verification.

> **Language policy:** English is the primary (native/default) language for the repository, documentation, catalog content, and interface. Indonesian is the secondary language, available through the `EN / ID` toggle and the `?lang=id` query parameter, with this Indonesian companion document in `DOKUMENTASI_PROJECT.md`.

---

## 1. Project Summary

Fashionia is an online fashion store with two main areas:

1. **Storefront (public and customers)**
   - Guests can browse the catalog and product detail pages without login.
   - Customers can register, log in, manage the cart, check out, apply vouchers, choose a simulated payment method, view order history, upload optional payment proof, and track orders (logged-in customers or guests with order number + phone).
2. **Admin panel**
   - Admins log in through a separate page.
   - Admins manage products, gallery images, size and color variants, stock, orders (including courier, tracking number, payment proof preview, and status history), shipping, promotions, vouchers, customers, and sales/profit reports.

The project was built for an academic thesis, so payments are **simulated** and are not connected to a real payment gateway.

---

## 2. Technology

- **Native PHP 8.2+** with the `mysqli` extension
- **MariaDB / MySQL** (XAMPP compatible)
- **HTML5, CSS3, vanilla JavaScript**
- **Three-layer architecture:** entry point → controller → view
- **Git** for version control
- **Python 3** for the automated verification script (`tools/verify.py`)

No PHP framework, Composer, or frontend build tool is used. All code runs directly on XAMPP.

---

## 3. Folder Structure

```text
fashionia-nicole/
├── index.php, login.php, register.php, ...   # Storefront entry points
├── cart.php, checkout.php, place_order.php   # Cart & order entry points
├── update_cart.php, add_to_cart.php, ...     # POST action handlers
├── admin/                                    # Admin panel entry points
├── app/controllers/                          # Storefront & auth page logic
│   └── admin/                                # Admin page logic
├── views/
│   ├── store/                                # Storefront templates
│   ├── admin/                                # Admin templates
│   └── layouts/                              # Header, footer, admin sidebar
├── assets/
│   ├── css/                                  # store.css, admin.css, tokens
│   └── js/                                   # app.js, vendor QR code
├── config/                                   # Database connection & app config
├── includes/                                 # Bootstrap, auth, CSRF, flash, i18n, helpers
├── database/
│   ├── db_sales_retail.sql                   # Full database dump (latest version)
│   ├── migration_v2.sql                      # Size & color variant migration
│   ├── migration_v3.sql                      # Per-size price migration
│   ├── migration_v4.sql                      # Per-product promotions & demo gallery
│   ├── migration_v5.sql                      # 20 new products + gallery + promotions
│   ├── migration_v6.sql                      # Natural size labels (One Size, Medium, 38–42)
│   ├── migration_v7.sql                      # Static shipping, courier/tracking, payment proof, order status log
│   ├── migration_v8.sql                      # English primary catalog descriptions & status log notes
│   └── migration_v9.sql                      # Per-size variant stock (product_variants.stock)
├── docs/                                     # User guide PDF
├── img/                                      # Product images, logo, banner
├── tools/
│   ├── verify.py                             # Automated end-to-end verification
│   └── shim.php                              # SQLite compatibility layer for tests
├── DOCUMENTATION.md                          # This document (English, primary)
├── DOKUMENTASI_PROJECT.md                    # Indonesian companion document (secondary)
└── README.md                                 # Short setup & feature guide (English)
```

### Architecture rules

- **Entry points** (`*.php`, `admin/*.php`) only load the matching controller.
- **Controllers** (`app/controllers/`) hold page logic and database queries.
- **Views** (`views/`) only display data. Views do not run SQL queries.
- Every query uses **prepared statements** (`mysqli_prepare`).
- Every POST form uses `csrf_field()` and is verified with `verify_csrf_or_redirect()`.
- All HTML output is escaped with the `e()` helper.

---

## 4. Database

Default database name: `db_sales_retail`.

### Main tables

| Table | Purpose |
|---|---|
| `categories` | Product categories: Women, Men, Shoes, Bags, Accessories |
| `products` | Product data: name, description, price, cost price (HPP), total stock (sum of size stock), main image |
| `product_images` | Additional gallery images per product |
| `product_variants` | Price and stock per size label (free-form, e.g. S–XL, 38–42, One Size, Medium) |
| `product_colors` | Color options per product |
| `promotions` | Discount promotions for a specific product or all products |
| `vouchers` | Voucher codes with percentage or fixed-amount discounts |
| `users` | Customer and admin accounts (separate roles) |
| `carts` | Customer shopping cart |
| `cart_items` | Cart items: product, quantity, size, color |
| `addresses` | Shipping address per order |
| `orders` | Order header: order number, voucher, discount, static shipping method/cost, courier, tracking number, total, status |
| `order_status_logs` | Status change history per order (status, note, timestamp) |
| `order_items` | Products in an order with price and cost price captured at checkout |
| `payments` | Simulated payment data and optional payment proof image |
| `banners` | Promotional banners (when used) |

### Important relations

- `products.category_id` → `categories.category_id`
- `product_images.product_id` → `products.product_id`
- `product_variants.product_id` → `products.product_id`
- `product_colors.product_id` → `products.product_id`
- `promotions.product_id` → `products.product_id` (`NULL` means all products)
- `cart_items.cart_id` → `carts.cart_id`
- `cart_items.product_id` → `products.product_id`
- `orders.user_id` → `users.user_id`
- `orders.address_id` → `addresses.address_id`
- `order_items.order_id` → `orders.order_id`
- `order_items.product_id` → `products.product_id`
- `order_status_logs.order_id` → `orders.order_id` (cascade delete)
- `payments.order_id` → `orders.order_id`

### Current data

- **35 products** in 5 categories:
  - Women: 10 products
  - Men: 8 products
  - Shoes: 7 products
  - Bags: 6 products
  - Accessories: 4 products
- Every product has:
  - 1 main image
  - 1 additional gallery image
  - Size variants according to product type:
    - Women's / men's clothing (IDs 16–26): S, M, L, XL
    - Shoes (IDs 27–30): 38–42
    - Bags (IDs 31–33): One Size or Medium
    - Accessories (IDs 34–35): One Size
  - 2–3 color choices
- **16 active promotions** for selected products (not every product has a discount).
- **2 demo vouchers:** `WELCOME10` and `HEMAT25K`.
- Product, promotion, and voucher descriptions in the dump are in English (primary catalog language).

### New products (IDs 16–35)

| ID | Category | Product | Base price | Promotion |
|---|---|---|---|---|
| 16 | Women | Floral Midi Dress | Rp 275.000 | 15% |
| 17 | Women | Linen Blend Blouse | Rp 195.000 | Rp 30.000 off |
| 18 | Women | Tailored Women Blazer | Rp 385.000 | 15% |
| 19 | Women | Pleated Midi Skirt | Rp 215.000 | - |
| 20 | Women | Ribbed Knit Cardigan | Rp 185.000 | - |
| 21 | Women | Satin Wrap Set | Rp 320.000 | - |
| 22 | Men | Oxford Cotton Shirt | Rp 245.000 | 15% |
| 23 | Men | Heavyweight Crew T-Shirt | Rp 135.000 | Rp 30.000 off |
| 24 | Men | Bomber Men Jacket | Rp 395.000 | - |
| 25 | Men | Slim Chino Pants | Rp 225.000 | - |
| 26 | Men | Pique Polo Shirt | Rp 175.000 | - |
| 27 | Shoes | Canvas Low Sneakers | Rp 265.000 | 15% |
| 28 | Shoes | Leather Penny Loafers | Rp 345.000 | Rp 30.000 off |
| 29 | Shoes | Comfort Strap Sandals | Rp 185.000 | - |
| 30 | Shoes | Suede Ankle Boots | Rp 425.000 | - (out of stock) |
| 31 | Bags | Structured Tote Bag | Rp 315.000 | 15% |
| 32 | Bags | Mini Sling Bag | Rp 195.000 | Rp 30.000 off |
| 33 | Bags | Everyday Backpack | Rp 275.000 | - |
| 34 | Accessories | Minimalist Wrist Watch | Rp 295.000 | - |
| 35 | Accessories | Classic Baseball Cap | Rp 115.000 | - |

For clothing and shoes, the price per size rises by Rp 10.000 from the smallest size. Bags and accessories use one base price. Each product's cost price (HPP) is about 62% of its selling price, so the margin is above the 5% minimum.

### Database migrations

- **Fresh database:** import `database/db_sales_retail.sql`.
- **Existing database with data:** back up first, then import in order:
  1. `database/migration_v2.sql`
  2. `database/migration_v3.sql`
  3. `database/migration_v4.sql`
  4. `database/migration_v5.sql`
  5. `database/migration_v6.sql` (only for databases that ran the old v5)
  6. `database/migration_v7.sql` (static shipping, courier/tracking, payment proof, order status log)
  7. `database/migration_v8.sql` (English product, promotion, and voucher descriptions; English status log backfill note)
  8. `database/migration_v9.sql` (per-size stock in `product_variants.stock`, backfilled from `products.stock`)

`migration_v5.sql` uses `INSERT IGNORE` and explicit IDs, so it is safe to run again without duplicating data. `migration_v6.sql` changes the size column to `varchar(20)` and replaces the variants of products 27–35 with natural labels. `migration_v7.sql` adds shipping, courier/tracking, and payment proof columns, plus the `order_status_logs` table. `migration_v8.sql` translates the seeded descriptions to English. `migration_v9.sql` adds `product_variants.stock` and splits each product's existing `products.stock` evenly across its size variants (the remainder goes to the first variant). `products.stock` remains the aggregate total.

---

## 5. Business Rules

### Price, HPP, and margin

- Every product has `price` (selling price) and `cost_price` (HPP).
- The selling price must be greater than HPP and at least 5% above HPP.
- This rule is checked when an admin creates or edits a product.
- Per-size prices must also keep a minimum 5% margin.

### Promotions

- Active promotions appear automatically in the catalog and product detail pages.
- A promotion can target a specific product (`promotions.product_id`) or all products (`NULL`).
- If several promotions match one product, the system picks the **single best promotion**. Promotions do not stack.
- The crossed original price and the sale price are shown on product cards and product detail pages.
- Only some products currently have promotions.

### Vouchers

- Vouchers appear only on the **checkout** page as clickable cards that fill the voucher code field.
- Vouchers are not shown on the home page, product detail pages, or cart.
- Vouchers are calculated from the subtotal after product promotions.
- A voucher has a minimum purchase, active dates, status, and usage limit.
- Voucher validation runs **inside the database transaction** when the order is created, to prevent double usage of the quota.
- If a voucher is invalid, the transaction is cancelled and the customer returns to checkout.

### Stock

- Stock is tracked per size in `product_variants.stock`. `products.stock` is always the sum of all size stock for that product.
- Products without size variants use `products.stock` directly.
- Size stock decreases when an order is created. The reduction uses the condition `stock >= quantity` so stock never goes negative, and then `products.stock` is synced from the variant total.
- When a customer adds a product to the cart, the total quantity in the cart for the same product and selected size cannot exceed that size's stock. Products without variants are checked against `products.stock`.
- The same per-size rule applies when the customer changes quantity in the cart.
- If an admin cancels an order, the size stock and total product stock are restored automatically.
- Admin product create/edit accepts per-size stock and recalculates the total product stock. On edit, a size whose stock field is not sent keeps its old stock. Negative or non-integer size stock is rejected.
- For products with size variants, direct stock update on the Inventory page is blocked with a clear message; the Inventory page links to the product edit page instead. Products without variants can still use quick stock update.
- The product detail page uses per-size stock: sizes with 0 stock are disabled and styled as out of stock, the first in-stock size is selected, the stock label follows the selected size, and the quantity limit is the selected size's stock.

### Order status and payment

- **COD:** order status `Pending`, payment status `Pending`. Payment becomes `Paid` when the order becomes `Delivered`.
- **Bank Transfer:** simulated as immediately `Paid`.
- **E-Wallet:** simulated as immediately `Paid`.
- Orders with status `Cancelled` are excluded from sales and profit reports.

### Sales and profit reports

- Only count orders with payment status `Paid` and order status not `Cancelled`.
- Revenue is the sum of order totals.
- HPP is the sum of `order_items.cost_price` captured at checkout.
- Profit = revenue − HPP.
- Margin = profit / revenue.

---

## 6. Storefront Features

### 6.1 Home / Catalog

- Hero banner and category navigation.
- Product search by name and description.
- **Live search suggestions** in the store header.
- Default home page shows products grouped by category (Uniqlo style).
- **Gender navigation:** All / Women / Men (`?gender=women|men`).
- **Sort:** Default (by category), Newest, Lowest price, Highest price, Best seller.
- **Filter drawer:** size, color, and price range, with active chips and reset.
- Filters and sort keep the active `category` and `search` parameters. The filter form prints each hidden parameter (including `category` and `search`) only once.
- When sort or a filter is active, the catalog shows one global sorted result grid.
- Product cards show:
  - Main image
  - Product name
  - Normal price or crossed original price + sale price
  - Single promotion/status label (`Sale` / out of stock)
  - Color swatches
  - Wishlist toggle (saved in the browser)
  - Sold count (`N sold`) when the product has sold, or low-stock text
- Sold count is calculated from `order_items` for non-`Cancelled` orders.

### 6.2 Product Detail

- Multi-image gallery:
  - Main image
  - Thumbnail strip under the image
  - Click a thumbnail to change the main image
  - Previous/next buttons
  - Left/right arrow keyboard navigation
- Size guide dialog adapted to the product category.
- Size options per product type (S–XL for clothing, 38–42 for shoes, One Size/Medium for bags and accessories) with individual prices and stock.
- Color options.
- Promotion price and badge follow the selected size.
- Sizes with 0 stock are disabled and shown as crossed out; the first size with stock above 0 is selected automatically.
- The stock label (available, low stock 1–5, or out of stock) and quantity input maximum follow the selected size.
- Add-to-cart button (login required to continue).
- Add-to-cart is disabled when all sizes have 0 stock.
- Low-stock label.
- Similar products (up to 4 from the same category).
- Dynamic WhatsApp share button that follows the selected size and color.
- Copy link button.
- Wishlist toggle.
- Sticky add-to-cart bar on mobile and sticky info panel on desktop.

### 6.3 Cart

- Login required.
- Shows product thumbnails next to product names.
- Shows selected size and color variants.
- Shows original and sale prices when applicable.
- Quantity stepper (−/+ buttons) with validation against stock of the selected size (or product stock when there are no variants).
- Remove item from the cart.
- Checkbox per item for **partial checkout**: only checked items go to checkout. All items and the select-all checkbox start checked, so the checkout button is active when the cart has items.
- Cart total and selected item total.

### 6.4 Checkout

- Login required.
- Order summary with product thumbnails.
- Shipping form: recipient name, phone, full address, city.
- Inline field validation; phone number must match an Indonesian mobile pattern (`^(\+62|62|0)8[0-9]{7,12}$`).
- **Static shipping options:**
  - `pickup` — Store pickup, free (default)
  - `sicepat_reg` — SiCepat REG, Rp 12.000
  - `jne_reg` — JNE REG, Rp 15.000
  - `jnt_reg` — J&T REG, Rp 18.000
- Payment method selection: COD, Bank Transfer, E-Wallet.
- Clickable voucher cards to fill the voucher code, plus manual input.
- Total = subtotal − discount + shipping cost.
- The place-order button shows the current total.

### 6.5 Simulated Payment

- **Bank Transfer**
  - Shows a mock Virtual Account number: `8808` + last 10 digits of the order number.
  - Shows mock account `1234567890` under `PT Fashionia Indonesia`.
- **E-Wallet**
  - Shows a mock QRIS QR code.
  - QR payload: `FASHIONIA-QRIS|ORDER=<number>|TOTAL=<total>|TYPE=DYNAMIC`.
  - The QR is generated in the browser using the local library `assets/js/vendor/qrcode.min.js`.
- **COD**
  - The order is created with status `Pending`.
  - Payment becomes `Paid` when an admin marks the order `Delivered`.

Payment helpers live in `includes/payment_helper.php`:
- `mock_va_number()`
- `mock_bank_account_number()`
- `mock_qr_payload()`

### 6.6 Customer Orders

- Order success page with payment details and optional payment proof upload.
- Payment proof upload accepts JPG, PNG, or WebP up to 2 MB and stores the file in `uploads/proofs/`.
- Order history (`my_orders.php`) with shipping cost and tracking number.
- Order tracking (`track_order.php`) with status stepper, timestamps, status timeline, courier/tracking number, and items.
- Guests can track with order number + the phone number used on the order.
- Logged-in customers can track without re-entering their phone number.

### 6.7 Account and Authentication

- Customer registration.
- Customer login at `login.php`.
- Admin login at `admin/login.php`.
- Customer and admin logins are separate; each login page rejects the other role.
- Logout.
- Forgot password and reset password.
- After registration, the customer is sent to the customer login page with the email filled in.

### 6.8 Language

- **Default (native) language: English (`en`).**
- **Secondary language: Indonesian (`id`).**
- EN/ID toggle on storefront and admin pages, and `?lang=en` / `?lang=id`.
- All UI text is stored in `includes/translations.php`.
- The language choice is saved in the session.

---

## 7. Admin Panel Features

Admins log in at `/admin/login.php`. Admin menu:

### 7.1 Dashboard

- Revenue, profit, order count, customer count, and low-stock summaries.
- Recent orders list.
- Products that need restocking.

### 7.2 Products

- Add a new product.
- Edit a product.
- Delete a product (rejected if the product appears in order history).
- Upload the main image.
- Upload **multiple gallery images** (`gallery_images[]`) with a new-image preview.
- Validate image files:
  - Real MIME type: JPEG, PNG, WebP
  - Maximum 2 MB per file
  - Safe file name: `prod_<random>.<ext>`
- In edit mode, gallery thumbnails are shown with a delete button per photo.
- Delete a gallery image through the `delete_gallery_image` action:
  - Removes the `product_images` row for the product
  - Removes the physical file if no other product uses it
- Set price and stock per size. Existing free-form size labels (e.g. One Size or Medium) are kept when editing. If a size stock field is not sent on edit, the old stock is kept.
- Total product stock is calculated automatically from the sum of size stock.
- Set color options.
- Set base price, HPP, and fallback stock with the minimum 5% margin validation.
- Thumbnail column in the product list.

### 7.3 Orders

- Search and filter orders.
- View item details, address, and payment details (including payment proof preview).
- Update order status, payment status, courier, and tracking number.
- Status changes write a row to `order_status_logs`.
- Orders view shows the status history timeline.
- Cancelling an order restores size stock and syncs total product stock.

### 7.4 Delivery

- Update delivery status: Processing, Shipped, Delivered.
- COD orders become `Paid` when set to `Delivered`.
- Status changes are logged in `order_status_logs`.

### 7.5 Inventory

- Stock summary.
- Low-stock and out-of-stock filters.
- Quick stock update for products without variants; negative stock is rejected.
- Products with size variants show an **Edit Size Stock** link to `products.php?edit=<id>` and reject direct stock updates with a clear message.

### 7.6 Sales & Profit

- Date range filter.
- Revenue, HPP, profit, and margin.
- Per-order table.
- Print view.
- Only counts `Paid` and non-`Cancelled` orders.

### 7.7 Marketing

- Create, activate/deactivate, and delete promotions.
- Promotions can target all products or a specific product.
- Create and manage vouchers.

### 7.8 Customers

- Customer list.
- Total orders and total spending per customer.

### 7.9 View Store

- Storefront preview while logged in as admin.
- Admin header has a button to return to the admin panel.

---

## 8. Main Flows

### 8.1 Customer shopping flow

1. Customer opens the catalog without login (English by default).
2. Customer searches, filters, or sorts products.
3. Customer opens a product detail page, views the gallery, chooses size and color.
4. Customer adds a product to the cart (sent to login if not logged in).
5. In the cart, the customer selects the items to check out.
6. At checkout, the customer fills in the address, chooses a shipping option and payment method, and selects an optional voucher.
7. The system validates the voucher inside the transaction.
8. The system creates the address, order, order items, payment, order status log, reduces stock, and clears the selected cart items.
9. The customer sees the success page with mock payment details and can upload payment proof.
10. The admin processes the order and updates status, courier, and tracking number.
11. The customer can track the order with the order number.

### 8.2 Partial checkout flow

1. Customer checks only some items in the cart.
2. Only the selected items go to checkout.
3. After the order is created, unselected items stay in the cart.

### 8.3 Promotion flow

1. Admin creates a promotion for a specific product or all products.
2. Catalog and product detail pages read active promotions.
3. The system picks the single best promotion per product.
4. Crossed original price and sale price are shown.

### 8.4 Voucher flow

1. Admin creates a voucher with a code, discount type, value, minimum purchase, dates, and quota.
2. Active vouchers appear as cards at checkout.
3. The customer clicks a card or types the code.
4. When the order is created, the system validates the voucher inside the transaction.
5. The discount is calculated from the subtotal after product promotions.
6. Order total = subtotal − voucher discount + shipping cost.

### 8.5 Simulated payment flow

1. Customer chooses a payment method.
2. For Bank Transfer, the success page shows the mock VA and mock bank account.
3. For E-Wallet, the success page shows a mock QRIS QR code.
4. For COD, the order stays `Pending` until an admin marks it `Delivered`.
5. The customer can optionally upload a payment proof image on the success page.

---

## 9. Security

- **Prepared statements** for every query that uses input.
- **CSRF token** on every POST form, verified on the server.
- **Output escaping** with `e()` to prevent XSS.
- **Password hashing** with `password_hash()` and `password_verify()`.
- **Session regeneration** after login.
- Session cookie uses `HttpOnly` and `SameSite=Lax`.
- **Role checks** for customer and admin pages.
- **Upload validation** by real MIME type and file size.
- **Random upload file names** so they cannot be guessed.
- **PHP errors are hidden** by default; enabled only with `APP_DEBUG=1`.
- **Database transactions** for order creation, stock reduction, and voucher validation.
- **Order cancellation** restores stock inside a transaction.
- **Generic error messages** on unexpected failures (no raw exception messages shown). A failed database connection is logged with `error_log()` and the user sees a generic message unless `APP_DEBUG=1` is set.

---

## 10. Configuration and Running on XAMPP

1. Place the project folder in `C:\xampp\htdocs\fashionia`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Create the `db_sales_retail` database with collation `utf8mb4_general_ci`.
5. Import `database/db_sales_retail.sql`.
6. Check `config/database.php`:
   - XAMPP defaults: host `localhost`, user `root`, empty password, database `db_sales_retail`.
   - They can be overridden with the environment variables `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`.
7. Open `http://localhost/fashionia/`.
8. Log in as admin at `http://localhost/fashionia/admin/login.php`.

For an existing database with data, do not import the full dump. Back up first, then import migration files `v2` through `v9` in order.

---

## 11. Automated Verification

The project has an end-to-end verification script:

```bash
python3 tools/verify.py
```

Expected result: **100 checks, FAILED 0**, with no PHP errors in the server log.

The script:
- Builds a temporary test database from `database/db_sales_retail.sql`.
- Starts a local PHP server.
- Tests guest, customer, and admin flows.
- Tests the catalog, search, sorting, filters, gender navigation, sold counts, gallery, cart, checkout, vouchers, mock payment, orders, cancellation, payment proof upload, guest tracking, and admin pages.
- Checks that the default UI language is English and that the EN/ID toggle works.
- Tests filter form hidden inputs are not duplicated.
- Tests cart checkboxes start checked.
- Tests per-size stock on the product detail page (out-of-stock size disabled, first in-stock size selected, quantity max), add-to-cart, update-cart, checkout deduction, and cancel restore.
- Tests admin size stock create/update, old stock retention when omitted, negative size stock rejection, and blocked direct stock update on Inventory.
- Tests voucher validation inside the transaction.
- Tests deleting a single gallery image.
- Confirms there are no PHP errors in the server log.

On Linux, the script uses `tools/shim.php` as a SQLite compatibility layer when the `mysqli` extension is not available. On XAMPP/MariaDB, do a short manual smoke test:

1. Open the catalog as a guest and check that the interface is in English.
2. Search for a product and try sorting/filtering.
3. Open a product detail page and try the gallery, size guide, and prev/next buttons.
4. Register and log in as a customer.
5. Toggle EN/ID and confirm the labels change.
6. Add two different products to the cart.
7. Check out with `WELCOME10` and a static shipping option.
8. Confirm the stocks decrease.
9. Log in as admin at `admin/login.php`.
10. Open all admin pages without errors.
11. Upload and delete a product gallery image.
12. Update an order with courier and tracking number, then track it as a guest.

---

## 12. Development Notes

- English is the primary language. Add new UI text to `includes/translations.php` for both `en` and `id` (English first).
- Every new POST form must use `csrf_field()` and `verify_csrf_or_redirect()`.
- Every new query must use a prepared statement.
- Every new output must use `e()`.
- Do not change the `$data` contract used by views without checking all related views.
- After changes, run `php -l` on modified files and `python3 tools/verify.py`.
- Save new product images in `img/` as JPEG/PNG/WebP.
- When adding products through admin, multiple gallery images can be uploaded at once.

---

## 13. Repository Status

- GitHub repository: `https://github.com/maruwahalhendrick/fashionia-nicole`
- Main branch: `main`
- The `docs/` folder contains one user guide PDF.
- Primary documentation: `DOCUMENTATION.md` (English); secondary documentation: `DOKUMENTASI_PROJECT.md` (Indonesian).
- Latest schema: v9 (`database/db_sales_retail.sql`), migrations `v2`–`v9`.
