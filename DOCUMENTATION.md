# Fashionia System Documentation and Technical Specification

**Thesis Title:** Development of a Web-Based Product Catalog and Order Management System for a Social Media Retail Business  
**Author:** Nicole  
**Program:** Undergraduate Information Systems (International Class)  
**System Version:** v23  
**Database Engine:** MariaDB 10.4+ / MySQL (`db_sales_retail`, 19 tables)  
**Target Environment:** Windows 10/11, XAMPP (Apache + PHP 8.2+ + MariaDB), Microsoft Edge and Google Chrome

## 1. System Purpose and Academic Scope

Fashionia is an individual undergraduate thesis project in Information Systems. The project models a complete fashion retail workflow from catalog discovery to order fulfillment and profit reporting. Every module was designed and verified by the author using native PHP 8, MySQLi prepared statements, modular CSS, and vanilla JavaScript.

The system addresses four operational problems common in small fashion retailers:
1. Variant stock discrepancies across garment sizes and footwear sizes.
2. Visual inconsistency between product colors selected on product pages and thumbnails shown in carts.
3. Unverified product reviews that lack purchase validation or sizing feedback.
4. Fragmented reporting between order revenue, cost of goods sold (COGS), and promotional discounts.

## 2. Architectural Design

The application implements a strict three-layer architecture to keep maintenance predictable and testable.

| Layer | Directory | Responsibility |
| :--- | :--- | :--- |
| Entry Layer | Root `*.php`, `admin/*.php` | Loads `includes/bootstrap.php`, runs one controller, and renders one view. |
| Controller Layer | `app/controllers/`, `app/controllers/admin/` | Validates input, enforces authentication and CSRF checks, and runs SQL queries. |
| Presentation Layer | `views/store/`, `views/admin/`, `views/layouts/` | Outputs escaped HTML using `e()` and translation keys via `t()`. |
| Shared Services | `includes/` | Provides authentication, CSRF tokens, flash messages, formatting, pricing, cart, voucher, payment, and i18n helpers. |

Database queries never appear inside view templates.

### 2.1 Development and Runtime Environment

| Component | Specification |
| :--- | :--- |
| Operating System | Windows 10 / Windows 11 |
| Local Web Server | XAMPP (Apache HTTP Server, PHP 8.2+ Native MySQLi, MariaDB 10.4+) |
| Supported Browsers | Microsoft Edge and Google Chrome (desktop and responsive mobile views) |
| Database Management | phpMyAdmin (included in XAMPP) |
| Version Control | Git and GitHub |

Business rules such as promotion matching, voucher validation, and stock deduction are centralized in `includes/pricing.php`, `includes/voucher.php`, and `includes/order_helper.php`.

## 3. Functional Modules

### 3.1 Customer Storefront (15 Controllers, 16 Views)
- **Catalog (`index.php`):** Single unified category navigation (All Products, Women, Men, Shoes, Bags, Accessories), compact hero banner hidden during active filters, 4-item homepage category previews, live search suggestions (`search_suggest.php`), sorting, and filter drawer.
- **Product Details (`product_details.php`):** Per-size pricing and stock pills, automatic default color matching to the catalog card image, per-color gallery switching, click-to-zoom `<dialog>` lightbox, category-aware size guides (S to XL for apparel, EU 36 to 42 for shoes), similar items, and verified customer reviews.
- **Wishlist (`wishlist.php`, `toggle_wishlist.php`):** Database-backed wishlist restricted to authenticated customers.
- **Cart and Checkout (`cart.php`, `add_to_cart.php`, `update_cart.php`, `remove_from_cart.php`, `checkout.php`, `place_order.php`):** Color-matched thumbnails, stock-checked quantity updates, partial item selection, shipping option cards, simulated payment details, and transactional order creation.
- **Order Tracking and Reviews (`order_success.php`, `upload_payment_proof.php`, `my_orders.php`, `track_order.php`, `reviews.php`, `submit_review.php`):** Guest and member order tracking, payment proof upload, and verified-buyer review submission.
- **Account Lifecycle (`register.php`, `login.php`, `logout.php`, `forgot_password.php`, `reset_password.php`):** Secure registration, role-scoped login, and password reset.

### 3.2 Administration Panel (11 Controllers, 11 Views)
- **Dashboard (`admin/dashboard.php`):** Displays KPI cards (revenue, profit, order count, AOV, profit margin, low/out-of-stock, customers), 4 native SVG analytics charts (14-day revenue & profit trend, order status donut, payment method breakdown, top 5 products), recent orders, and low-stock alerts.
- **Product Management (`admin/products.php`):** Structured 4-section form with inline validation, thousand-separator price inputs, draft auto-save, automatic fallback placeholder (`placeholder-product.svg`), live table search, multi-image galleries, per-size stock/prices, and unified per-color image cards with one-click color removal.
- **Order and Logistics (`admin/orders.php`, `admin/logistics.php`):** Handles payment status confirmation, shipping courier assignment, tracking numbers, status audit logs, and cancellation restocking.
- **Inventory (`admin/inventory.php`, `admin/update_stock.php`):** Monitors stock levels and enforces variant-level editing for multi-size items.
- **Marketing (`admin/marketing.php`):** Manages product-specific or store-wide promotions and discount vouchers with inline validation, auto-uppercase voucher codes, active/inactive toggles, and deletion.
- **Reviews, Customers, Sales Profit, and Store Preview (`admin/reviews.php`, `admin/customers.php`, `admin/sales_profit.php`, `admin/store_preview.php`):** Supports review moderation, customer order summaries, date-filtered revenue and COGS profit reports, and live storefront previews.

## 4. Database Design and Data Dictionary (19 Tables)

The relational schema in `database/db_sales_retail.sql` consists of 19 InnoDB tables grouped into four domains.

### 4.1 User and Access Domain
| Table | Primary Key | Key Columns | Purpose |
| :--- | :--- | :--- | :--- |
| `users` | `user_id` | `full_name`, `email` (unique), `password`, `phone`, `role` (`customer`/`admin`), `created_at` | Stores customer and administrator accounts. |
| `addresses` | `address_id` | `user_id` (FK), `recipient_name`, `phone`, `full_address`, `city` | Stores customer shipping destinations. |
| `wishlists` | `wishlist_id` | `user_id` (FK), `product_id` (FK), `created_at` | Persists saved favorite items per customer. |

### 4.2 Catalog and Variant Domain
| Table | Primary Key | Key Columns | Purpose |
| :--- | :--- | :--- | :--- |
| `categories` | `category_id` | `category_name` | Organizes items into Women, Men, Shoes, Bags, and Accessories. |
| `products` | `product_id` | `category_id` (FK), `product_name`, `description`, `price`, `cost_price`, `stock`, `image`, `created_at` | Stores core product records, base pricing, COGS, and aggregate stock. |
| `product_variants` | `variant_id` | `product_id` (FK), `size`, `price`, `stock` | Stores size-specific prices and stock counts per product. |
| `product_colors` | `color_id` | `product_id` (FK), `color_name` | Lists available color options per product. |
| `product_images` | `image_id` | `product_id` (FK), `image_name` | Stores general additional gallery images. |
| `product_color_images` | `color_image_id` | `product_id` (FK), `color_name`, `image_name`, `sort_order` | Maps each color swatch to its studio gallery image set. |
| `product_reviews` | `review_id` | `product_id` (FK), `user_id` (FK), `rating` (1 to 5), `fit_score` (`small`/`true`/`large`), `comment`, `created_at` | Stores verified customer ratings, sizing feedback, and written reviews. |

### 4.3 Cart and Order Transaction Domain
| Table | Primary Key | Key Columns | Purpose |
| :--- | :--- | :--- | :--- |
| `carts` | `cart_id` | `user_id` (FK), `created_at` | Links an active shopping cart to a customer. |
| `cart_items` | `cart_item_id` | `cart_id` (FK), `product_id` (FK), `quantity`, `selected_size`, `selected_color` | Stores cart line items with chosen size and color. |
| `orders` | `order_id` | `user_id` (FK), `address_id` (FK), `order_number` (unique), `voucher_code`, `discount_amount`, `shipping_method`, `shipping_cost`, `total_amount`, `order_status`, `tracking_number`, `courier`, `created_at` | Records order headers, shipping details, discounts, and fulfillment state. |
| `order_items` | `order_item_id` | `order_id` (FK), `product_id` (FK), `product_name`, `quantity`, `price`, `cost_price`, `selected_size`, `selected_color` | Snapshots purchased items, unit sale prices, and unit COGS at checkout. |
| `order_status_logs` | `log_id` | `order_id` (FK), `status`, `note`, `created_at` | Maintains a timestamped audit trail of order status transitions. |
| `payments` | `payment_id` | `order_id` (FK), `payment_method`, `payment_status`, `payment_date`, `proof_image` | Tracks payment method, confirmation status, and uploaded proof files. |

### 4.4 Marketing and Merchandising Domain
| Table | Primary Key | Key Columns | Purpose |
| :--- | :--- | :--- | :--- |
| `promotions` | `promotion_id` | `product_id` (nullable FK), `promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`, `created_at` | Defines active percentage or fixed discounts for one product or all products. |
| `vouchers` | `voucher_id` | `voucher_code` (unique), `description`, `discount_type`, `discount_value`, `minimum_purchase`, `start_date`, `end_date`, `usage_limit`, `status`, `created_at` | Defines checkout coupon codes with minimum spend and usage limits. |
| `banners` | `banner_id` | `banner_title`, `banner_image`, `banner_link`, `start_date`, `end_date`, `status`, `created_at` | Stores promotional storefront banner records. |

## 5. Core Business Logic Rules

1. **Per-Size Stock Integrity:** For products with size variants, `products.stock` is computed as the sum of `product_variants.stock`. Direct edits to aggregate stock are blocked on `admin/inventory.php` for variant products.
2. **Category-Consistent Sizing:** Women and Men apparel use `S, M, L, XL`. Footwear uses numeric EU sizes (`36` to `40` for heels and `38` to `42` for sneakers, loafers, sandals, and boots). Handbags and Accessories use `One Size`, and the Everyday Backpack uses `Medium`.
3. **Color-to-Image Resolution:** Selecting a color swatch on the PDP dynamically switches the main image, thumbnail strip, and lightbox array using `product_color_images`. Cart and checkout views display the color-matched thumbnail through a single correlated query without N+1 queries.
4. **Transactional Checkout and Restocking:** `place_order.php` executes stock checks, variant stock deductions, voucher validation, order insertion, and cart cleanup inside a database transaction. Cancelling an order from the admin panel restores both variant stock and aggregate product stock.
5. **Verified-Buyer Review Gating:** A customer can submit a review only after purchasing that product in a non-cancelled order. One review is allowed per customer per product. Fit Score bars and selectors appear only for apparel and footwear, and remain hidden for `One Size` categories.
6. **Profit Calculation:** `admin/sales_profit.php` calculates gross profit strictly from paid, non-cancelled orders using the snapshotted `order_items.price` and `order_items.cost_price` values.

## 6. Security Controls

- **CSRF Protection:** Every state-changing POST form validates a session-bound token via `includes/csrf.php`.
- **SQL Injection Prevention:** All dynamic queries use MySQLi prepared statements with bound parameter types.
- **XSS Mitigation:** All dynamic HTML output passes through the `e()` helper (`htmlspecialchars` with `ENT_QUOTES` and UTF-8).
- **Authentication Hardening:** Passwords use `password_hash()` and `password_verify()`. Login triggers `session_regenerate_id(true)`, and session cookies enforce `HttpOnly` and `SameSite=Lax`.
- **Role Isolation:** Customer and administrator authentication flows are separated and enforce explicit role checks on every protected route.
- **Upload Validation & Directory Hardening:** Product images and payment proofs are validated by real MIME type (`finfo` with `getimagesize()` fallback), allowed extensions, and a 2 MB size limit. Internal directories (`config/`, `database/`, `includes/`, `app/`) deny direct HTTP access via `.htaccess`, while `uploads/` and `img/` disable directory indexing and script execution.

## 7. Automated Verification Summary

The verification script (`python tools/verify.py` in Windows PowerShell or Command Prompt) boots a local PHP server against a clean test database initialized from `database/db_sales_retail.sql`. Interactive UI checks were verified on Windows in Microsoft Edge and Google Chrome. It executes **114 end-to-end assertions** covering:

- Bilingual rendering (English default and Indonesian switch).
- Public catalog browsing, category navigation, live search, sorting, and filtering.
- Product detail rendering, per-size pricing and stock rules, color gallery switching, and lightbox markup.
- Registration, role isolation, login, wishlist persistence, cart validation, and partial checkout.
- Voucher redemption, stock deduction, payment proof upload, guest and member order tracking, and cancellation restock.
- Verified-buyer review submission and admin review moderation.
- Admin CRUD for products, per-size stock, per-color images, promotions, vouchers, orders, logistics, and profit reports.
- Server error log audit confirming zero PHP notices, warnings, or fatal errors.
