-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Updated for Fashionia v2 (cost_price, voucher support, synced payments, demo promo/vouchers)
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sales_retail`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `address_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `full_address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `addresses`
--

INSERT INTO `addresses` (`address_id`, `user_id`, `recipient_name`, `phone`, `full_address`, `city`) VALUES
(1, 2, 'NICOLE NESTER FAKA\'ABU BOSKI-MARK', '085353663561', 'jakarta selatan\r\njl. jaya mandala III no 15', 'jakarta selatan'),
(2, 2, 'Test Customer', '081234567890', 'Jl. Merdeka No. 10', 'Jakarta'),
(3, 2, 'Test Customer', '081234567890', 'jakarta selatan\r\njl. jaya mandala III no 15', 'jakarta selatan'),
(4, 3, 'Sila Assem', '08138323585', 'Cicantayan, Aldika Desain, gang bakti.', 'Sukabumi'),
(5, 3, 'Sila Assem', '08138323585', 'Cicantayan Aldika Desain gang bakti', 'Sukabumi'),
(6, 3, 'falen', '087878990999', 'medan', 'medan');

-- --------------------------------------------------------

--
-- Table structure for table `banners`
--

CREATE TABLE `banners` (
  `banner_id` int(11) NOT NULL,
  `banner_title` varchar(150) NOT NULL,
  `banner_image` varchar(255) NOT NULL,
  `banner_link` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`cart_id`, `user_id`, `created_at`) VALUES
(1, 2, '2026-12-05 11:35:06'),
(2, 3, '2026-12-07 21:22:47');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `selected_size` varchar(20) DEFAULT NULL,
  `selected_color` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(1, 'Women'),
(2, 'Men'),
(3, 'Shoes'),
(4, 'Bags'),
(5, 'Accessories');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `address_id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `voucher_code` varchar(50) DEFAULT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `order_status` varchar(30) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `address_id`, `order_number`, `voucher_code`, `discount_amount`, `total_amount`, `order_status`, `created_at`) VALUES
(1, 2, 1, 'FASH20261205180028434', NULL, 0.00, 250000.00, 'Delivered', '2026-12-05 17:00:28'),
(2, 2, 2, 'FASH20261205213626763', NULL, 0.00, 180000.00, 'Delivered', '2026-12-05 20:36:26'),
(3, 2, 3, 'FASH20261207163608744', NULL, 0.00, 2450000.00, 'Pending', '2026-12-07 15:36:08'),
(4, 3, 4, 'FASH20261207235816834', NULL, 0.00, 230000.00, 'Delivered', '2026-12-07 22:58:16'),
(5, 3, 5, 'FASH20261208013447874', NULL, 0.00, 350000.00, 'Shipped', '2026-12-08 00:34:47'),
(6, 3, 6, 'FASH20261208074715819', NULL, 0.00, 2300000.00, 'Shipped', '2026-12-08 06:47:15');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selected_size` varchar(20) DEFAULT NULL,
  `selected_color` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`, `cost_price`, `selected_size`, `selected_color`) VALUES
(1, 1, 1, 'Elegant Women Outfit', 1, 250000.00, 155000.00, NULL, NULL),
(2, 2, 14, 'Mens Accessories Set', 1, 180000.00, 110000.00, NULL, NULL),
(3, 3, 13, 'Black Luxury Handbag', 7, 350000.00, 215000.00, NULL, NULL),
(4, 4, 10, 'Black High-Top Sneakers', 1, 230000.00, 145000.00, NULL, NULL),
(5, 5, 13, 'Black Luxury Handbag', 1, 350000.00, 215000.00, NULL, NULL),
(6, 6, 10, 'Black High-Top Sneakers', 10, 230000.00, 145000.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_status` varchar(30) DEFAULT 'Pending',
  `payment_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `order_id`, `payment_method`, `payment_status`, `payment_date`) VALUES
(1, 1, 'COD', 'Paid', '2026-12-05 17:00:28'),
(2, 2, 'COD', 'Paid', '2026-12-05 20:36:26'),
(3, 3, 'COD', 'Pending', NULL),
(4, 4, 'COD', 'Paid', '2026-12-07 22:58:16'),
(5, 5, 'COD', 'Pending', NULL),
(6, 6, 'E-Wallet', 'Paid', '2026-12-08 06:47:15');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `cost_price`, `stock`, `image`, `created_at`) VALUES
(1, 1, 'Elegant Women Outfit', 'Stylish cardigan and trousers.', 250000.00, 155000.00, 15, 'women1.jpeg', '2026-12-05 08:35:13'),
(2, 1, 'Women Casual Outfit', 'Perfect for everyday wear.', 180000.00, 110000.00, 15, 'women2.jpeg', '2026-12-05 08:35:13'),
(3, 1, 'Chic Women Style', 'Look elegant and confident.', 220000.00, 135000.00, 15, 'women3.jpeg', '2026-12-05 08:35:13'),
(4, 1, 'Classic Women Jacket', 'A beautiful casual look.', 200000.00, 125000.00, 15, 'women4.jpeg', '2026-12-05 08:35:13'),
(5, 2, 'Men Classic Outfit', 'Smart and comfortable style.', 200000.00, 125000.00, 15, 'men1.jpeg', '2026-12-05 08:35:13'),
(6, 2, 'Men Casual Shirt', 'Relaxed everyday fashion.', 150000.00, 92000.00, 15, 'men2.jpeg', '2026-12-05 08:35:13'),
(7, 2, 'Men Long Coat', 'Modern and sophisticated.', 350000.00, 215000.00, 15, 'men3.jpeg', '2026-12-05 08:35:13'),
(8, 3, 'Black Sport Sneakers', 'Comfortable everyday shoes.', 250000.00, 155000.00, 0, 'shoes1.jpeg', '2026-12-05 08:35:13'),
(9, 3, 'Elegant Cream Heels', 'Perfect for special occasions.', 280000.00, 175000.00, 15, 'shoes2.jpeg', '2026-12-05 08:35:13'),
(10, 3, 'Black High-Top Sneakers', 'Classic casual footwear.', 230000.00, 145000.00, 5, 'shoes3.jpeg', '2026-12-05 08:35:13'),
(11, 4, 'Elegant Handbag', 'A stylish everyday accessory.', 300000.00, 185000.00, 15, 'bags1.jpeg', '2026-12-05 08:35:13'),
(12, 4, 'Classic Fashion Bag', 'Complete your outfit.', 280000.00, 172000.00, 15, 'bags2.jpeg', '2026-12-05 08:35:13'),
(13, 4, 'Black Luxury Handbag', 'Simple and elegant design.', 350000.00, 215000.00, 15, 'bags3.jpeg', '2026-12-05 08:35:13'),
(14, 5, 'Mens Accessories Set', 'Stylish everyday essentials.', 180000.00, 110000.00, 15, 'accessories1.jpeg', '2026-12-05 08:35:13'),
(15, 5, 'Womens Accessories Set', 'Beautiful jewellery and accessories.', 200000.00, 125000.00, 15, 'accessories2.jpeg', '2026-12-05 08:35:13');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `image_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `promotion_id` int(11) NOT NULL,
  `promotion_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `promotions`
--

INSERT INTO `promotions` (`promotion_id`, `promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 'New Season Fashion Sale', 'Diskon koleksi terbaru hingga 15% untuk semua kategori.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(2, 'Payday Style Deal', 'Potongan langsung Rp 30.000 untuk belanja koleksi pilihan.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `phone`, `role`, `created_at`) VALUES
(2, 'Fashionia Admin', 'admin@fashionia.com', '$2y$10$6y04kTX2zy.EDCyTdCVOKedwGf6TFMaTZ4ytGDlNPc4uaU4Q7wGTy', '081234567890', 'admin', '2026-12-04 18:22:16'),
(3, 'Dorsila', 'dorsilaassem@gmail.com', '$2y$10$nX.XbxuM6iB6KIS879N.Ged0VOGxDqQHvKzfLKHdIPz0EIC.d4Gse', '08138323585', 'customer', '2026-12-07 21:14:45'),
(4, 'sila assem', 'boskinicole973@gmail.com', '$2y$10$ckqDFTuIZzvrfx/dzI7Yb..c4qBVn/cUwpO1GVnAzO.DeSdTZHVui', '08138323585', 'customer', '2026-12-07 21:18:55');

-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `voucher_id` int(11) NOT NULL,
  `voucher_code` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `minimum_purchase` decimal(10,2) DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vouchers`
--

INSERT INTO `vouchers` (`voucher_id`, `voucher_code`, `description`, `discount_type`, `discount_value`, `minimum_purchase`, `start_date`, `end_date`, `usage_limit`, `status`, `created_at`) VALUES
(1, 'WELCOME10', 'Diskon 10% untuk pelanggan baru (min. belanja Rp 150.000).', 'percentage', 10.00, 150000.00, '2026-12-01', '2027-12-31', 100, 'active', '2026-12-15 17:00:00'),
(2, 'HEMAT25K', 'Potongan langsung Rp 25.000 (min. belanja Rp 200.000).', 'fixed', 25000.00, 200000.00, '2026-12-01', '2027-12-31', 50, 'active', '2026-12-15 17:00:00');

--
-- Indexes for dumped tables
--

ALTER TABLE `addresses`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `banners`
  ADD PRIMARY KEY (`banner_id`);

ALTER TABLE `carts`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD KEY `cart_id` (`cart_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `address_id` (`address_id`);

ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `order_id` (`order_id`);

ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

ALTER TABLE `product_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `promotions`
  ADD PRIMARY KEY (`promotion_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`voucher_id`),
  ADD UNIQUE KEY `voucher_code` (`voucher_code`);

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `addresses`
  MODIFY `address_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `banners`
  MODIFY `banner_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `carts`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

ALTER TABLE `product_images`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `promotions`
  MODIFY `promotion_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `vouchers`
  MODIFY `voucher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`),
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`);

ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
