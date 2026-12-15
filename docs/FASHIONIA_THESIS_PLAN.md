# Fashionia Thesis Development Plan

**Project:** Fashionia E-Commerce (PHP native + MariaDB via XAMPP localhost)  
**Target:** Solo student skripsi/thesis — realistic MVP scope  
**URL:** `http://localhost/fashionia/`  
**Tech stack:** XAMPP (Apache + MariaDB + PHP 8.2), VS Code, native PHP/MySQLi  
**Source:** `/tmp/fashionia_extract/fashionia/` (27 PHP files)  
**Database:** `db_sales_retail.sql` (14 tables, MariaDB 10.4.32)  
**Output document:** `FASHIONIA_THESIS_PLAN.md`

---

## 1. Realistic Scope Definition (MVP vs Nice-to-Have)

**Context:** You are a solo student working on XAMPP localhost with a ~7/10 functioning core store. The existing code already implements: product catalog, categories, search, login/register, cart, checkout (COD/Bank Transfer/E-Wallet), order placement with stock deduction, order history, order tracking, admin dashboard, inventory, logistics, and marketing (promotions). Admin `orders.php` is empty (0 bytes).

**Thesis reality:** A skripsi is graded on (a) a working system that demonstrates the claimed features, (b) clean documentation (Bab 1–5), (c) a defensible database design, and (d) a live demo that does not crash. You do NOT need a production-grade, secure-by-default e-commerce platform. You need a **coherent, demonstrable MVP** plus honest documentation of limitations and future work.

### MVP (must deliver for thesis pass)

| Module | MVP scope (demo-ready) | Rationale |
|--------|------------------------|-----------|
| Users/Auth | Register, login, logout, password hash (`password_hash`/`password_verify`), role-based access (customer vs admin) | Already works; keep |
| Product catalog | List products, filter by category (5 categories), search, product detail page | Already works; keep |
| Shopping cart | Add/update/remove items, stock check, cart persists per user | Already works; keep |
| Checkout | Delivery address form, payment method (COD / Bank Transfer / E-Wallet), place order in transaction, order number, stock deduction | Already works; keep |
| Order management | My orders (customer), order tracking by order number | Already works; keep |
| Admin panel | Dashboard cards, manage products (add), inventory/stock update, logistics, promotions (create/list) | Mostly works; fix empty `admin/orders.php` |
| Database | `db_sales_retail` with 14 tables, seed data (categories, products, users incl. 1 admin) | Already exists |

### Out of MVP (nice-to-have / future work, Bab 5)

- Product images gallery (`product_images` table is empty) — single image per product is fine for MVP
- Vouchers/discount codes at checkout (`vouchers` table empty)
- Banners on homepage (`banners` table empty)
- Payment status sync with order status (currently all payments = `Pending`)
- Email notifications, PDF invoice, real payment gateway (Midtrans/etc.)
- User profile/address book management, multiple addresses
- Product reviews/ratings, wishlist
- Admin: order status change, sales/profit reports, export CSV
- Pagination on product/admin lists
- Rate-limiting, CSRF tokens, `session_regenerate_id`, DB password, prepared statements everywhere (see §4 — do the critical subset at least)

**Bottom line:** Ship the MVP above. Everything nice-to-have goes into "future work" in Bab 5 so the examiner sees you scoped realistically, not that you failed to build it.

---

## 2. Phased Development Roadmap (Time Estimates)

Assume **~10–12 weeks** effective solo development time (part-time around classes). Buffers built in for XAMPP/MySQL quirks and demo rehearsals.

### Phase 0 — Baseline & Environment (Week 1)
- Install/verify XAMPP, confirm `http://localhost/fashionia/` loads
- Import `db_sales_retail.sql`, verify 14 tables + seed data
- Audit current 27 PHP files; list broken/empty files (`admin/orders.php` is 0 bytes)
- Set up VS Code, a local git repo (optional but recommended for thesis artifacts)
- **Deliverable:** Running localhost store; bug list documented
- **Estimate:** 1 week

### Phase 1 — Critical Pre-Demo Fixes (Weeks 2–3)
Apply the fixes in §4 (database password, prepared statements on the two vulnerable files, CSRF tokens on mutating forms, `session_regenerate_id`, `display_errors` off, order-number collision, `place_order.php` `$item` scope bug, sync payment↔order status, fill `admin/orders.php`).
- **Deliverable:** Stable demo build; no crashes on happy path
- **Estimate:** 2 weeks

### Phase 2 — MVP Feature Completion (Weeks 4–6)
- Implement working `admin/orders.php` (list orders, view detail, update status)
- Seed demo data: a few products per category, 2–3 test customers, sample orders/payments
- Polish navigation (active states, cart count, mobile responsiveness)
- Basic input validation & user-friendly error messages (no raw `die()` strings to users)
- **Deliverable:** Complete MVP end-to-end: browse → cart → checkout → order → admin view
- **Estimate:** 3 weeks

### Phase 3 — Testing & Demo Prep (Weeks 7–8)
- Write a demo script (fixed sequence of actions that always works)
- Test edge cases: out-of-stock, empty cart checkout, wrong login, invalid order number
- Prepare screenshots + screen recording for thesis documentation
- Dry-run the demo with a friend acting as examiner
- **Deliverable:** Demo script + recorded walkthrough + screenshot set
- **Estimate:** 2 weeks

### Phase 4 — Thesis Writing (Bab 1–5) (Weeks 9–10)
- Write chapters per §3 checklist, insert screenshots, ER diagrams, use cases
- Align documentation to actual built MVP (do not document nice-to-have as built)
- **Deliverable:** Complete thesis draft
- **Estimate:** 2 weeks

### Phase 5 — Revision & Final Demo (Weeks 11–12)
- Incorporate supervisor/penguji feedback
- Final demo rehearsal on a fresh XAMPP install (proves reproducibility)
- **Deliverable:** Final thesis + demo-ready localhost bundle
- **Estimate:** 2 weeks

**Total:** ~12 weeks (with buffer). If you have less time, compress Phase 3–4 and ship only §4 critical fixes + happy-path demo.

---

## 3. Documentation Checklist Mapped to Thesis Chapters (Bab 1–5)

### Bab 1 — Pendahuluan (Introduction)
- [ ] 1.1 Latar belakang (e-commerce growth, UMKM fashion, local store need)
- [ ] 1.2 Rumusan masalah (what problem Fashionia solves, current gaps)
- [ ] 1.3 Tujuan penelitian
- [ ] 1.4 Manfaat penelitian
- [ ] 1.5 Lingkup dan batasan (explicitly state MVP scope + out-of-scope items — this protects you)
- [ ] 1.6 Definisi operasional terms
- [ ] 1.7 Struktur tulisan

### Bab 2 — Tinjauan Pustaka / Landasan Teori (Literature Review)
- [ ] E-commerce concepts, SDLC, UML
- [ ] PHP + MySQLi, XAMPP, MariaDB
- [ ] Security basics (SQL injection, CSRF, XSS, hashing, sessions) — cite your own security review
- [ ] Existing similar systems / comparison table
- [ ] Tools & hardware/software requirements

### Bab 3 — Analisis dan Desain Sistem (System Analysis & Design)
- [ ] Requirement analysis (functional + non-functional)
- [ ] Use case diagram (customer: browse, cart, checkout, orders; admin: products, orders, inventory, logistics, promotions)
- [ ] Activity diagrams (checkout flow, place order, stock deduction)
- [ ] ER diagram (14 tables: users, categories, products, carts, cart_items, orders, order_items, payments, addresses, banners, promotions, product_images, vouchers)
- [ ] Database design (table definitions, PK/FK — note missing FKs as a known limitation)
- [ ] Interface design (wireframes/screenshots of existing pages)
- [ ] System architecture (XAMPP localhost, client-server on one machine)

### Bab 4 — Implementasi dan Pengujian (Implementation & Testing)
- [ ] Development environment (XAMPP version, PHP 8.2, MariaDB 10.4.32, VS Code)
- [ ] Code snippets (key files: login, place_order, admin dashboard)
- [ ] Database implementation (import script, seed data)
- [ ] Testing: black-box test cases (login, add to cart, checkout, out-of-stock), results table
- [ ] User acceptance / demo results
- [ ] Known limitations (security gaps documented, planned fixes)

### Bab 5 — Kesimpulan dan Saran (Conclusion & Recommendations)
- [ ] Kesimpulan (MVP delivered, core features work, meets objectives)
- [ ] Limitation of the study (honest: localhost-only, no production security hardening yet, empty optional tables)
- [ ] Saran / future work (nice-to-have list: voucher, banners, payment gateway, CSRF everywhere, rate limit, pagination, admin sales report)
- [ ] Kesimpulan pembuat (optional personal reflection)

**Cross-cutting:** Every figure/screenshot must match the actual MVP build. Do not document features you did not build.

---

## 4. Critical Pre-Demo Fixes (Do Before the Examiner Sees It)

These are the items most likely to crash the demo or embarrass you during questioning. Priority order:

### P1 — Do before demo (demo-stoppers / embarrassing)

1. **Fix `admin/orders.php` (0 bytes)** — Implement at minimum: list all orders with status, view order detail + items, update order status. Examiners will click "Manage Orders" and it must not be blank/404.
2. **Database password** — `config/database.php` uses `root` with no password. Create a dedicated `fashionia` user with limited privileges and update `config/database.php`. Do not hardcode secrets in thesis if avoidable (use a config constant).
3. **Prepared statements on remaining string-interpolation queries** — `index.php` category query (`WHERE category_id = $category_id`) and `admin/inventory.php` product list. Even though `$category_id` is cast to int, convert to prepared statements for consistency and to answer examiner questions.
4. **Turn off `display_errors`** — `admin/marketing.php` has `error_reporting(E_ALL); ini_set('display_errors', 1);`. Remove or guard behind a dev flag so path/db info never leaks to users.
5. **Sync payment ↔ order status** — All 6 sample payments are `Pending` while some orders are `Delivered`/`Shipped`. Update payments to match order status in seed data and in `place_order.php` (set payment status appropriately on order creation).

### P2 — Do before demo (bugs that can crash checkout)

6. **`place_order.php` `$item` scope bug** — The stock-deduction `affected_rows` check references `$item` outside the `foreach` loop. Fix scoping so stock validation is correct and no undefined-variable warning fires.
7. **Order number collision** — `rand(100,999)` only 900 combos. Use `uniqid()` or timestamp + random string to avoid duplicate order numbers under concurrent/demo clicks.
8. **No CSRF protection** — Add a simple CSRF token to all POST forms (login, register, checkout, admin add product/stock/promotion). Minimum viable: generate token in `$_SESSION`, embed hidden field, verify on submit.
9. **Session regeneration** — Call `session_regenerate_id(true)` immediately after successful login in `login.php` to mitigate session fixation.
10. **Stock going negative / overselling** — `update_stock.php` and inventory need validation that stock cannot be negative; `place_order.php` already checks `stock >= ?` — keep it.

### P3 — Document as known limitations (fix after thesis if time)

11. Empty optional tables: `cart_items`, `banners`, `promotions`, `product_images`, `vouchers` — seed a few rows so the admin marketing/inventory pages aren't empty during demo.
12. Missing FK `orders`↔`payments` direct constraint — acceptable for MVP; document in Bab 4 limitations.
13. Rate-limiting on login/register/forgot-password — nice-to-have, document as future work.
14. `footer.php` broken CSS — minor, fix cosmetics if time permits.

---

## 5. Success Criteria for Passing Thesis

Your skripsi passes if the examiner is convinced the system works, matches the documentation, and you understand what you built. Concrete criteria:

### A. Demo success (weighted heavily)
- [ ] `http://localhost/fashionia/` loads on a fresh XAMPP install without errors
- [ ] Happy path works end-to-end: register → login → browse → add to cart → checkout → order success → view order in "My Orders" → admin sees order
- [ ] Admin "Manage Orders" page is functional (not the empty 0-byte file)
- [ ] No PHP warnings/notices visible to the user during demo
- [ ] Demo script can be executed by someone other than you (reproducible)

### B. Documentation quality
- [ ] Bab 1–5 all present and internally consistent (what's documented = what's built)
- [ ] ER diagram matches the actual 14-table schema
- [ ] Screenshots match the live localhost UI (no stock photos of other sites)
- [ ] Test cases with pass/fail results included (Bab 4)
- [ ] Limitations honestly stated (localhost-only, security gaps, empty optional tables) — honesty scores points; overclaiming loses them

### C. Defensibility (viva questions)
- [ ] You can explain how SQL injection is prevented (prepared statements) — and honestly admit where they're not yet applied
- [ ] You can explain the transaction in `place_order.php` (begin/commit/rollback)
- [ ] You can explain stock deduction and why it prevents overselling
- [ ] You can explain why `admin/orders.php` was empty and how you fixed it
- [ ] You can distinguish MVP (built) from future work (not built) without defensiveness

### D. Minimum grading bar
- Core e-commerce features (catalog, cart, checkout, orders, admin) functional: **must**
- Database design (ER + normalized tables) present: **must**
- Code readable, mostly consistent, no fatal errors: **must**
- Security: at least P1 fixes applied; gaps documented honestly: **should**
- Nice-to-have features implemented: **bonus, not required**

**Pass signal:** Examiner says "sistemnya berjalan, dokumentasinya lengkap, dan mahasiswa memahami apa yang dibangun." If you hit the A–D criteria above, you're in good shape.

---

## Suggested Immediate Next Step

1. Open `admin/orders.php` (currently 0 bytes) and implement order list + status update — this is your #1 demo blocker.
2. Apply the P1 security fixes (§4) on a copy, test on localhost.
3. Seed a few rows into `promotions`/`banners` so admin pages look populated during demo.
4. Write Bab 3–4 from the actual code, not from what you plan to build later.
