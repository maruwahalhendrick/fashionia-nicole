# Changelog

All notable system updates for the Fashionia thesis project are documented in this file.

## [v24] 2026-12-23
- Changed order payment status to always start as `Pending` until admin verifies it, for all payment methods.
- Added payment validity windows: 15 minutes for E-Wallet/QRIS and 24 hours for Bank Transfer, with a countdown, expiry label, and blocked proof upload after expiry.
- Added `.htaccess` deny rules for internal folders (`app/`, `config/`, `database/`, `includes/`, `img/`, `uploads/`) on Apache.
- Updated payment details, order success, translations, documentation, and verification suite (116 checks).
- Fixed the verify harness SQLite timestamp defaults to use local time so expiry checks match the app timezone.

## [v22] 2026-12-19
- Applied the full audit and UX patch: strict-mode-safe SQL queries (explicit GROUP BY columns, payment status filter, review ordering), variant stock availability in cart, and wishlist state on the storefront.
- Added fallback placeholder image handling for products without an image (`img/placeholder-product.svg`).
- Added live search toolbars to admin customers, products, inventory, and logistics, plus quick status filters and review moderation improvements.
- Added live voucher discount and shipping total estimate at checkout, improved product quantity limits for out-of-stock variants, and mobile responsive polish for admin pages.

## [v17] 2026-12-19
- Added inline validation, draft-preserving form state, and thousand-separator input parsing to admin marketing promotions and vouchers.
- Added live search, stock filter buttons, and per-variant stock pills to admin inventory.
- Added responsive styles for the new marketing and inventory controls.

## [v16] 2026-12-19
- Added live search and quick status filter pills to the admin orders list, including support for searching recipient, phone, courier, tracking number, and product names.
- Added live search, status filter, and courier/tracking columns to the admin delivery list.
- Added payment proof link indicator in admin orders.
- Fixed empty admin product cost price to default to 0 instead of failing validation.
- Added responsive styles for the new admin live-search controls.

## [v15] 2026-12-18
- Added automatic thousand-separator formatting (for example `21.000`) to admin product price, cost price, and variant price inputs, with server-side parsing for formatted values.
- Reworked the admin product add/edit form into sectioned cards with inline field validation, minimum-margin price hints, and draft-preserving form state.
- Unified per-color image management into one media grid with color chips, inline upload, and delete actions.
- Added a filter toolbar to the product list and highlighted the row being edited.

## [v14] 2026-12-18
- Added sales charts to the admin dashboard: 14-day revenue and profit trend, order status donut, payment method breakdown, and top products by item revenue.
- Added Average Order Value and Profit Margin KPI cards using paid, non-cancelled orders.
- Added bilingual English/Indonesian labels and responsive, print-safe chart styles without external libraries.

## [v13] 2026-12-18 (Commit `668c56c`, `5ac01c4`)
- Standardized variant sizes across legacy products: `#8` and `#10` to EU `38` to `42`, `#9` heels to EU `36` to `40`, and `#11` to `#15` bags and accessories to `One Size` (`database/migration_v13.sql`).
- Synced default PDP color selection with each product's catalog card image.
- Hidden redundant Size Guide buttons and Fit Score controls on `One Size` categories (Bags and Accessories).
- Kept Wishlist and Share actions visible on out-of-stock product pages and expanded the shoe size guide to include sizes `36` and `37`.
- Added 9 missing swatch hex definitions in `includes/format.php` (`Dusty Pink`, `Sage`, `Charcoal`, `Mocha`, `Emerald`, `Champagne`, `Light Blue`, `Sand`, `Taupe`).
- Replaced all 43 legacy product images (`#1` to `#15` base, alt, and color variants) with uniform `900x900` warm studio photography without third-party brand logos.

## [v12] 2026-12-18 (Commit `0c18b27`)
- Added verified-buyer Customer Reviews and Fit Score (`product_reviews` table via `migration_v12.sql`, `reviews.php`, `submit_review.php`, `admin/reviews.php`).
- Added native `<dialog>` click-to-zoom lightbox on the product detail gallery.
- Consolidated catalog navigation into a single category subheader with 4-item homepage category previews and `1:1` product cards.
- Upgraded checkout shipping selection with structured carrier cards and static rate estimates.
- Expanded automated verification suite to 114 checks.

## [v11] 2026-12-18 (Commit `35ab4b2`)
- Migrated customer wishlist from browser storage to the `wishlists` database table (`migration_v11.sql`, `wishlist.php`, `toggle_wishlist.php`).
- Added color-matched product thumbnails in `cart.php` and `checkout.php`.
- Added admin per-color image upload and deletion in `admin/products.php` with `getimagesize()` MIME fallback.
- Polished gallery thumbnail grids, active wishlist heart state, and empty-state layouts.

## [v10] 2026-12-18 (Commit `08d3e12`, `72b6bbc`, `f8a6934`)
- Added `product_color_images` table (`migration_v10.sql`) mapping 116 color-variant images across all 35 products.
- Wired interactive color-to-gallery switching on the product detail page.
- Restricted wishlist buttons to authenticated customer accounts.

## [v9] 2026-12-18 (Commit `7baa636`)
- Added per-size inventory tracking (`product_variants.stock` via `migration_v9.sql`) with automatic aggregate sync to `products.stock`.
- Enforced variant-level stock management in `admin/inventory.php` and `admin/products.php`.

## [v8] 2026-12-18 (Commit `1df0c57`)
- Set English as the primary default language (`migration_v8.sql`) with Indonesian as the secondary toggle language.

## [v1 to v7] Initial Build and Core Operations (Commits `23c3a68` to `3a60ff9`)
- Built three-layer PHP 8 + MariaDB storefront and admin architecture (`migration_v2.sql` to `migration_v7.sql`).
- Implemented 35-product catalog, live search autocomplete, promotions, vouchers, partial checkout, simulated payment instructions, order status logs, and sales profit reporting.
