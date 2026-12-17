-- Fashionia v3 migration
-- Adds product variants (size S-XL with per-size price), product colors,
-- and product-specific promotion targeting.
-- Run once on an existing v2 database. Back up the database first.

ALTER TABLE `promotions`
  ADD COLUMN `product_id` int(11) DEFAULT NULL AFTER `promotion_id`,
  ADD KEY `product_id` (`product_id`);

CREATE TABLE `product_variants` (
  `variant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(5) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  PRIMARY KEY (`variant_id`),
  UNIQUE KEY `product_size` (`product_id`,`size`),
  CONSTRAINT `product_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `product_colors` (
  `color_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `color_name` varchar(50) NOT NULL,
  PRIMARY KEY (`color_id`),
  UNIQUE KEY `product_color` (`product_id`,`color_name`),
  CONSTRAINT `product_colors_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `product_variants` MODIFY `variant_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `product_colors` MODIFY `color_id` int(11) NOT NULL AUTO_INCREMENT;

INSERT INTO `product_variants` (`product_id`, `size`, `price`) VALUES
(1, 'S', 250000.00), (1, 'M', 260000.00), (1, 'L', 270000.00), (1, 'XL', 280000.00),
(2, 'S', 180000.00), (2, 'M', 190000.00), (2, 'L', 200000.00), (2, 'XL', 210000.00),
(3, 'S', 220000.00), (3, 'M', 230000.00), (3, 'L', 240000.00), (3, 'XL', 250000.00),
(4, 'S', 200000.00), (4, 'M', 210000.00), (4, 'L', 220000.00), (4, 'XL', 230000.00),
(5, 'S', 200000.00), (5, 'M', 210000.00), (5, 'L', 220000.00), (5, 'XL', 230000.00),
(6, 'S', 150000.00), (6, 'M', 160000.00), (6, 'L', 170000.00), (6, 'XL', 180000.00),
(7, 'S', 350000.00), (7, 'M', 360000.00), (7, 'L', 370000.00), (7, 'XL', 380000.00),
(8, 'S', 250000.00), (8, 'M', 260000.00), (8, 'L', 270000.00), (8, 'XL', 280000.00),
(9, 'S', 280000.00), (9, 'M', 290000.00), (9, 'L', 300000.00), (9, 'XL', 310000.00),
(10, 'S', 230000.00), (10, 'M', 240000.00), (10, 'L', 250000.00), (10, 'XL', 260000.00),
(11, 'S', 300000.00), (11, 'M', 310000.00), (11, 'L', 320000.00), (11, 'XL', 330000.00),
(12, 'S', 280000.00), (12, 'M', 290000.00), (12, 'L', 300000.00), (12, 'XL', 310000.00),
(13, 'S', 350000.00), (13, 'M', 360000.00), (13, 'L', 370000.00), (13, 'XL', 380000.00),
(14, 'S', 180000.00), (14, 'M', 190000.00), (14, 'L', 200000.00), (14, 'XL', 210000.00),
(15, 'S', 200000.00), (15, 'M', 210000.00), (15, 'L', 220000.00), (15, 'XL', 230000.00);

INSERT INTO `product_colors` (`product_id`, `color_name`) VALUES
(1, 'Black'), (1, 'Cream'), (1, 'Navy'),
(2, 'Black'), (2, 'White'), (2, 'Cream'),
(3, 'Black'), (3, 'Cream'),
(4, 'Black'), (4, 'Navy'),
(5, 'Black'), (5, 'Navy'), (5, 'Grey'),
(6, 'White'), (6, 'Black'), (6, 'Navy'),
(7, 'Black'), (7, 'Grey'),
(8, 'Black'), (8, 'White'),
(9, 'Cream'), (9, 'Black'),
(10, 'Black'), (10, 'White'),
(11, 'Black'), (11, 'Brown'),
(12, 'Brown'), (12, 'Black'), (12, 'Cream'),
(13, 'Black'), (13, 'Brown'),
(14, 'Gold'), (14, 'Silver'), (14, 'Black'),
(15, 'Gold'), (15, 'Silver');
