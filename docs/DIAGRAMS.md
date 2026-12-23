# Fashionia System Diagrams

**Thesis Title:** Development of a Web-Based Product Catalog and Order Management System for a Social Media Retail Business  
**Author:** Nicole  
**Version:** v23

All diagrams below use Mermaid syntax. They render natively on GitHub and can be exported as high-resolution PNG or SVG figures for Chapter 3 (System Analysis and Design) of the thesis.

## 1. Three-Layer System Architecture

```mermaid
flowchart LR
    Client["Web Browser (Customer / Admin)"] --> Entry["Entry Layer (index.php, admin/*.php)"]
    Entry --> Bootstrap["Bootstrap & Helpers (includes/*.php)"]
    Bootstrap --> Controller["Controller Layer (app/controllers/*)"]
    Controller --> DB[("MariaDB: db_sales_retail (19 Tables)")]
    Controller --> View["Presentation Layer (views/*, assets/*)"]
    View --> Client
```

## 2. Use Case Overview

```mermaid
flowchart TB
    Guest["Guest Visitor"]
    Customer["Registered Customer"]
    Admin["Store Administrator"]

    Guest --> UC1["Browse Catalog, Filter & Search"]
    Guest --> UC2["View Product Details, Colors & Lightbox"]
    Guest --> UC3["Track Order by Number & Phone"]
    Guest --> UC4["Register & Login"]

    Customer --> UC5["Manage Database Wishlist"]
    Customer --> UC6["Manage Cart & Partial Checkout"]
    Customer --> UC7["Apply Voucher & Upload Payment Proof"]
    Customer --> UC8["Submit Verified Review & Fit Score"]

    Admin --> UC9["Manage Products, Sizes & Color Images"]
    Admin --> UC10["Verify Payments & Update Order Status"]
    Admin --> UC11["Manage Promotions & Vouchers"]
    Admin --> UC12["Moderate Reviews & View Profit Reports"]
```

## 3. Entity-Relationship Diagram (19 Tables)

```mermaid
erDiagram
    users ||--o{ addresses : "owns"
    users ||--o{ wishlists : "saves"
    users ||--o| carts : "has"
    users ||--o{ orders : "places"
    users ||--o{ product_reviews : "writes"

    categories ||--o{ products : "groups"
    products ||--o{ product_variants : "has sizes"
    products ||--o{ product_colors : "has colors"
    products ||--o{ product_images : "has gallery"
    products ||--o{ product_color_images : "maps color photos"
    products ||--o{ promotions : "receives"
    products ||--o{ wishlists : "saved in"
    products ||--o{ cart_items : "added to"
    products ||--o{ order_items : "ordered in"
    products ||--o{ product_reviews : "reviewed by"

    carts ||--o{ cart_items : "contains"
    addresses ||--o{ orders : "delivers to"
    orders ||--o{ order_items : "includes"
    orders ||--o{ order_status_logs : "logs"
    orders ||--o| payments : "paid via"

    vouchers {
        int voucher_id PK
        string voucher_code UK
        string discount_type
        decimal discount_value
        decimal minimum_purchase
    }

    banners {
        int banner_id PK
        string banner_title
        string banner_image
        string status
    }
```

## 4. Transactional Checkout Sequence

```mermaid
sequenceDiagram
    actor C as Customer
    participant CO as checkout.php
    participant PO as place_order.php
    participant DB as MariaDB (Transaction)

    C->>CO: Select cart items, address, shipping, payment, voucher
    CO->>PO: POST form with CSRF token
    PO->>DB: BEGIN TRANSACTION
    PO->>DB: Verify selected size stock in product_variants
    PO->>DB: Validate voucher rules and usage limit
    PO->>DB: INSERT orders, order_items, payments, order_status_logs
    PO->>DB: UPDATE product_variants.stock and products.stock
    PO->>DB: DELETE purchased rows from cart_items
    PO->>DB: COMMIT
    PO-->>C: Redirect to order_success.php with order summary
```

## 5. Order Fulfillment and Verified Review Workflow

```mermaid
flowchart TD
    A["Order Placed (Pending)"] --> B{"Payment Method"}
    B -->|Bank Transfer / E-Wallet| C["Customer Uploads Payment Proof"]
    B -->|COD| D["Admin Reviews Order"]
    C --> D
    D --> E{"Approve or Cancel?"}
    E -->|Cancel| F["Status: Cancelled + Auto Restock Variants"]
    E -->|Approve| G["Status: Processing -> Shipped (Tracking Added)"]
    G --> H["Status: Delivered"]
    H --> I["Customer Eligible for Verified Review"]
    I --> J["Submit Rating, Comment & Fit Score (Apparel/Shoes)"]
```
