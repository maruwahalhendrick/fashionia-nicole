-- Migration v13: Fix inconsistent variant sizes for Shoes (#8-#10), Bags (#11-#13), and Accessories (#14-#15)
-- Safe to run multiple times (idempotent).

DELETE FROM `product_variants` WHERE `product_id` IN (8, 9, 10, 11, 12, 13, 14, 15);

INSERT INTO `product_variants` (`product_id`, `size`, `price`, `stock`) VALUES
-- #8 Black Sport Sneakers (Shoes: 38-42, total stock 0)
(8, '38', 250000.00, 0),
(8, '39', 250000.00, 0),
(8, '40', 250000.00, 0),
(8, '41', 250000.00, 0),
(8, '42', 250000.00, 0),
-- #9 Elegant Cream Heels (Shoes: 36-40, total stock 15)
(9, '36', 280000.00, 3),
(9, '37', 280000.00, 3),
(9, '38', 280000.00, 3),
(9, '39', 280000.00, 3),
(9, '40', 280000.00, 3),
-- #10 Black High-Top Sneakers (Shoes: 38-42, total stock 5)
(10, '38', 230000.00, 1),
(10, '39', 230000.00, 1),
(10, '40', 230000.00, 1),
(10, '41', 230000.00, 1),
(10, '42', 230000.00, 1),
-- #11-#13 Bags: One Size (total stock 15 each)
(11, 'One Size', 300000.00, 15),
(12, 'One Size', 280000.00, 15),
(13, 'One Size', 350000.00, 15),
-- #14-#15 Accessories: One Size (total stock 15 each)
(14, 'One Size', 180000.00, 15),
(15, 'One Size', 200000.00, 15);
