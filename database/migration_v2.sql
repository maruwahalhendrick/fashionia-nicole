-- Fashionia v2 Migration Script (for existing db_sales_retail databases)
-- Run in phpMyAdmin / MariaDB on database `db_sales_retail`

ALTER TABLE `products`
  ADD COLUMN `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `price`;

ALTER TABLE `order_items`
  ADD COLUMN `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `price`;

ALTER TABLE `orders`
  ADD COLUMN `voucher_code` varchar(50) DEFAULT NULL AFTER `order_number`,
  ADD COLUMN `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `voucher_code`;

-- Backfill realistic cost_price (~62% of selling price) for existing products
UPDATE `products` SET `cost_price` = ROUND(`price` * 0.62, 2) WHERE `cost_price` = 0.00;

-- Backfill historical cost_price for existing order_items
UPDATE `order_items` oi
JOIN `products` p ON oi.`product_id` = p.`product_id`
SET oi.`cost_price` = p.`cost_price`
WHERE oi.`cost_price` = 0.00;

-- Sync payment status with delivered/e-wallet shipped orders
UPDATE `payments` p
JOIN `orders` o ON p.`order_id` = o.`order_id`
SET p.`payment_status` = 'Paid',
    p.`payment_date` = COALESCE(p.`payment_date`, o.`created_at`)
WHERE (o.`order_status` = 'Delivered')
   OR (p.`payment_method` IN ('E-Wallet', 'Bank Transfer') AND o.`order_status` IN ('Processing', 'Shipped', 'Delivered'));

-- Seed demo promotions (only if empty)
INSERT INTO `promotions` (`promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`)
SELECT 'New Season Fashion Sale', 'Diskon koleksi terbaru hingga 15% untuk semua kategori.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active'
WHERE NOT EXISTS (SELECT 1 FROM `promotions` LIMIT 1);

INSERT INTO `promotions` (`promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`)
SELECT 'Payday Style Deal', 'Potongan langsung Rp 30.000 untuk belanja koleksi pilihan.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active'
WHERE (SELECT COUNT(*) FROM `promotions`) < 2;

-- Seed demo vouchers
INSERT IGNORE INTO `vouchers` (`voucher_code`, `description`, `discount_type`, `discount_value`, `minimum_purchase`, `start_date`, `end_date`, `usage_limit`, `status`) VALUES
('WELCOME10', 'Diskon 10% untuk pelanggan baru (min. belanja Rp 150.000).', 'percentage', 10.00, 150000.00, '2026-12-01', '2027-12-31', 100, 'active'),
('HEMAT25K', 'Potongan langsung Rp 25.000 (min. belanja Rp 200.000).', 'fixed', 25000.00, 200000.00, '2026-12-01', '2027-12-31', 50, 'active');
