-- Fashionia v6 Migration Script (for databases that already ran v5)
-- Replaces S-XL labels for products 27-35 with natural fashion sizes:
-- Shoes: EU 38-42, Bags: One Size / Medium, Accessories: One Size.

ALTER TABLE `product_variants` MODIFY COLUMN `size` varchar(20) NOT NULL;

DELETE FROM `product_variants` WHERE `product_id` IN (27, 28, 29, 30, 31, 32, 33, 34, 35);

INSERT INTO `product_variants` (`variant_id`, `product_id`, `size`, `price`) VALUES
(105, 27, '38', 265000.00),
(106, 27, '39', 275000.00),
(107, 27, '40', 285000.00),
(108, 27, '41', 295000.00),
(109, 27, '42', 305000.00),
(110, 28, '38', 345000.00),
(111, 28, '39', 355000.00),
(112, 28, '40', 365000.00),
(113, 28, '41', 375000.00),
(114, 28, '42', 385000.00),
(115, 29, '38', 185000.00),
(116, 29, '39', 195000.00),
(117, 29, '40', 205000.00),
(118, 29, '41', 215000.00),
(119, 29, '42', 225000.00),
(120, 30, '38', 425000.00),
(121, 30, '39', 435000.00),
(122, 30, '40', 445000.00),
(123, 30, '41', 455000.00),
(124, 30, '42', 465000.00),
(125, 31, 'One Size', 315000.00),
(126, 32, 'One Size', 195000.00),
(127, 33, 'Medium', 275000.00),
(128, 34, 'One Size', 295000.00),
(129, 35, 'One Size', 115000.00);

ALTER TABLE `product_variants` AUTO_INCREMENT = 130;
