-- Fashionia v4 Migration Script (for existing db_sales_retail databases)
-- Scope promotions to selected products so only some catalog items are discounted.

UPDATE `promotions` SET `product_id` = 1, `promotion_name` = 'New Season Fashion Sale', `description` = 'Diskon 15% untuk koleksi pilihan.' WHERE `promotion_id` = 1;
UPDATE `promotions` SET `product_id` = 2, `promotion_name` = 'Payday Style Deal', `description` = 'Potongan langsung Rp 30.000 untuk koleksi pilihan.' WHERE `promotion_id` = 2;

INSERT INTO `promotions` (`product_id`, `promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`) VALUES
(3, 'New Season Fashion Sale', 'Diskon 15% untuk koleksi pilihan.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active'),
(5, 'New Season Fashion Sale', 'Diskon 15% untuk koleksi pilihan.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active'),
(7, 'New Season Fashion Sale', 'Diskon 15% untuk koleksi pilihan.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active'),
(11, 'Payday Style Deal', 'Potongan langsung Rp 30.000 untuk koleksi pilihan.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active'),
(13, 'Payday Style Deal', 'Potongan langsung Rp 30.000 untuk koleksi pilihan.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active');

-- Demo extra gallery images
INSERT INTO `product_images` (`product_id`, `image_name`)
SELECT 1, 'women1_alt.jpeg' WHERE NOT EXISTS (SELECT 1 FROM `product_images` WHERE `product_id` = 1 AND `image_name` = 'women1_alt.jpeg');
INSERT INTO `product_images` (`product_id`, `image_name`)
SELECT 11, 'bags1_alt.jpeg' WHERE NOT EXISTS (SELECT 1 FROM `product_images` WHERE `product_id` = 11 AND `image_name` = 'bags1_alt.jpeg');
