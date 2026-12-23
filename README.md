# Fashionia: Web-Based Product Catalog and Order Management System

**Thesis Title:** Development of a Web-Based Product Catalog and Order Management System for a Social Media Retail Business  
**Author:** Nicole  
**Project Type:** Undergraduate Thesis Project (Information Systems, International Program)  
**Current Version:** v23 (Updated from v13 baseline `668c56c`)  
**Technology Stack:** PHP 8.2+ (Native MySQLi), MariaDB 10.4+, HTML5, CSS3, Vanilla JavaScript  
**Development Environment:** Windows 10/11, XAMPP (Apache and MariaDB), Microsoft Edge and Google Chrome

## 1. Overview

Fashionia is a web-based retail information system developed for an undergraduate thesis in Information Systems. The application supports end-to-end fashion commerce for both customers and store administrators. It separates presentation, business logic, and data access into a clean three-layer structure without external PHP frameworks.

The system serves a curated catalog of 35 fashion items across five categories: Women, Men, Shoes, Bags, and Accessories. English is the default interface language, and Indonesian is available through a session-based language toggle.

## 2. Visual Catalog Preview

All 35 catalog products share a uniform studio photography style across base views and color variants.

![Fashionia 35-Product Studio Catalog](docs/screenshots/catalog_35_products.jpg)

Live interface screenshots (Storefront Home, Product Detail, Checkout, and Admin Panel) can be stored in `docs/screenshots/` following the naming guide in `docs/screenshots/README.md`.

## 3. Core Functional Scope

### Customer Storefront
- **Public Catalog and Search:** Guests can browse categories, search with live autocomplete, sort results, and filter by size, color, and price.
- **Product Detail Page (PDP):** Displays per-size pricing, per-size stock, color swatches with automatic gallery switching, click-to-zoom lightbox, size guides, and similar items.
- **Wishlist Persistence:** Logged-in customers can save and remove favorite products in the `wishlists` database table.
- **Cart and Partial Checkout:** Customers can adjust item quantities against available size stock and select specific items for checkout.
- **Checkout and Order Tracking:** Supports delivery addresses, shipping options, simulated payment instructions (COD, Bank Transfer, E-Wallet), voucher redemption, payment proof upload, and order status tracking.
- **Verified Customer Reviews:** Buyers who purchased a product can submit star ratings, comments, and Fit Score ratings for apparel and footwear.

### Administration Panel
- **Separate Authentication:** Admin access is isolated at `/admin/login.php` with strict role checks.
- **Dashboard Overview & Sales Analytics:** Summarizes revenue, profit, AOV, profit margin, order volume, low-stock alerts, customer counts, and 4 native SVG analytics charts (14-day revenue/profit trend, order status donut, payment method breakdown, and top-performing products).
- **Product and Variant Management:** Supports 4-section product CRUD with inline validation, thousand-separator price inputs, localStorage draft auto-save, fallback placeholder imagery (`placeholder-product.svg`), gallery uploads, per-size stock and pricing, and unified per-color media cards with quick remove.
- **Order and Delivery Operations:** Enables live search filtering, quick status pills, payment verification, courier and tracking number entry, status history logging, and automatic restocking upon cancellation.
- **Inventory, Marketing, Reviews, and Reports:** Provides live-searchable stock monitoring with per-size variant pills, product-scoped promotions and vouchers (create/toggle/delete), review moderation, customer summaries, clickable Store Preview, and printable sales profit reports.

## 4. Architecture and Directory Structure

The application follows a three-layer architecture:

1. **Entry Points (`*.php`, `admin/*.php`):** Bootstrap the session and load the matching controller.
2. **Controllers (`app/controllers/`):** Execute validation, business rules, and prepared SQL queries.
3. **Views (`views/`, `assets/`, `img/`):** Render escaped HTML templates without running database queries.

```text
fashionia-nicole/
├── index.php, product_details.php, ...   # Storefront entry points
├── admin/                                # Admin entry points (11 modules)
├── app/controllers/                      # Storefront (15) and admin (11) controllers
├── views/                                # Store (16), admin (11), and layout (3) templates
├── assets/                               # Modular CSS tokens, store/admin styles, UI scripts
├── config/                               # Application and database configuration
├── includes/                             # Auth, CSRF, flash, i18n, pricing, voucher helpers (12 files)
├── database/                             # Full schema dump (19 tables) and migrations v2 to v13
├── docs/                                 # Mermaid diagrams and screenshot assets
├── img/                                  # Unified studio product images and brand assets
├── tools/                                # Automated E2E verification suite (114 checks)
├── README.md                             # Project overview and setup guide
├── DOCUMENTATION.md                      # Academic technical specification and data dictionary
└── CHANGELOG.md                          # Version history from v1 to v23
```

## 5. Local Installation (Windows, XAMPP, and MariaDB)

1. Place the project folder inside `C:\xampp\htdocs\fashionia`.
2. Start **Apache** and **MySQL** (MariaDB) from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` and create a database named `db_sales_retail` with collation `utf8mb4_general_ci`.
4. Choose one database setup path:
   - **Fresh installation:** Import `database/db_sales_retail.sql` into `db_sales_retail`. This dump already includes all 19 tables and updates through v13.
   - **Upgrade from an older database:** Back up the database first, then run the missing files in order from `database/migration_v2.sql` through `database/migration_v13.sql`.
5. Verify credentials in `config/database.php` (default XAMPP values: host `localhost`, user `root`, empty password, database `db_sales_retail`).
6. Open `http://localhost/fashionia/` (storefront) or `http://localhost/fashionia/admin/login.php` (admin panel) in **Microsoft Edge** or **Google Chrome**.

### Seeded Demo Vouchers
- `WELCOME10`: 10% discount with a minimum purchase of Rp 150.000.
- `HEMAT25K`: Rp 25.000 fixed discount with a minimum purchase of Rp 200.000.

## 6. Automated Verification

The repository includes an automated end-to-end verification script that tests storefront flows, stock deductions, vouchers, reviews, wishlist persistence, and admin CRUD operations.

Run the command below from Windows PowerShell or Command Prompt (ensure PHP and Python 3 are in the Windows `PATH`, or use `py tools/verify.py`):

```powershell
python tools/verify.py
```

Expected output: **114 checks passed, 0 failed, and 0 PHP errors.**

Manual browser verification was performed on **Windows** using **Microsoft Edge** and **Google Chrome** against the local XAMPP server.

## 7. Documentation Index

- `DOCUMENTATION.md`: Full academic system specification, 19-table data dictionary, business logic rules, and security controls.
- `docs/DIAGRAMS.md`: System architecture, 19-table ERD, use case, sequence, and workflow diagrams in Mermaid syntax.
- `CHANGELOG.md`: Structured version log for tracking releases and minor revisions.
