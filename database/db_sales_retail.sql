-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Base dump: initial db_sales_retail.sql (Dec 15, 2026)
-- Added for Fashionia v2: cost_price, voucher support, synced payments, demo promo/vouchers
-- Added for Fashionia v3: product variants (size/color prices) and product-specific promotions
-- Added for Fashionia v7: static shipping, courier/tracking number, payment proof, order status logs
-- Added for Fashionia v8: English primary catalog descriptions and status log notes
-- Added for Fashionia v9: per-size variant stock (product_variants.stock), synced with products.stock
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
  `shipping_method` varchar(50) NOT NULL DEFAULT 'pickup',
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `order_status` varchar(30) DEFAULT 'Pending',
  `tracking_number` varchar(100) DEFAULT NULL,
  `courier` varchar(50) DEFAULT NULL,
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
-- Table structure for table `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `log_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(30) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_status_logs`
--

INSERT INTO `order_status_logs` (`log_id`, `order_id`, `status`, `note`, `created_at`) VALUES
(1, 1, 'Delivered', 'Order created.', '2026-12-05 17:00:28'),
(2, 2, 'Delivered', 'Order created.', '2026-12-05 20:36:26'),
(3, 3, 'Pending', 'Order created.', '2026-12-07 15:36:08'),
(4, 4, 'Delivered', 'Order created.', '2026-12-07 22:58:16'),
(5, 5, 'Shipped', 'Order created.', '2026-12-08 00:34:47'),
(6, 6, 'Shipped', 'Order created.', '2026-12-08 06:47:15');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_status` varchar(30) DEFAULT 'Pending',
  `payment_date` timestamp NULL DEFAULT NULL,
  `proof_image` varchar(255) DEFAULT NULL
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
(15, 5, 'Womens Accessories Set', 'Beautiful jewellery and accessories.', 200000.00, 125000.00, 15, 'accessories2.jpeg', '2026-12-05 08:35:13'),
(16, 1, 'Floral Midi Dress', 'Midi dress with a floral print and soft cut, suited to casual and semi-formal occasions.', 275000.00, 170000.00, 18, 'prod_women_dress.jpg', '2026-12-17 10:00:00'),
(17, 1, 'Linen Blend Blouse', 'Lightweight, breathable linen-blend blouse for everyday wear.', 195000.00, 120000.00, 22, 'prod_women_blouse.jpg', '2026-12-17 10:00:00'),
(18, 1, 'Tailored Women Blazer', 'Neatly tailored women''s blazer for a professional look.', 385000.00, 240000.00, 12, 'prod_women_blazer.jpg', '2026-12-17 10:00:00'),
(19, 1, 'Pleated Midi Skirt', 'Pleated midi skirt that pairs easily with your favorite tops.', 215000.00, 133000.00, 20, 'prod_women_skirt.jpg', '2026-12-17 10:00:00'),
(20, 1, 'Ribbed Knit Cardigan', 'Ribbed knit cardigan, comfortable for cool weather.', 185000.00, 115000.00, 25, 'prod_women_cardigan.jpg', '2026-12-17 10:00:00'),
(21, 1, 'Satin Wrap Set', 'Satin blouse and trousers set with an elegant silhouette.', 320000.00, 198000.00, 4, 'prod_women_set.jpg', '2026-12-17 10:00:00'),
(22, 2, 'Oxford Cotton Shirt', 'Premium cotton oxford shirt for work and formal events.', 245000.00, 152000.00, 20, 'prod_men_shirt.jpg', '2026-12-17 10:00:00'),
(23, 2, 'Heavyweight Crew T-Shirt', 'Heavyweight crew-neck T-shirt that is comfortable and holds its shape.', 135000.00, 84000.00, 30, 'prod_men_tshirt.jpg', '2026-12-17 10:00:00'),
(24, 2, 'Bomber Men Jacket', 'Men''s bomber jacket with a light fabric and modern cut.', 395000.00, 245000.00, 11, 'prod_men_jacket.jpg', '2026-12-17 10:00:00'),
(25, 2, 'Slim Chino Pants', 'Neat slim-fit chino trousers for casual and work styles.', 225000.00, 140000.00, 16, 'prod_men_chinos.jpg', '2026-12-17 10:00:00'),
(26, 2, 'Pique Polo Shirt', 'Pique polo shirt with a neat collar and breathable fabric.', 175000.00, 108000.00, 24, 'prod_men_polo.jpg', '2026-12-17 10:00:00'),
(27, 3, 'Canvas Low Sneakers', 'Lightweight low-top canvas sneakers for daily wear.', 265000.00, 164000.00, 14, 'prod_shoes_canvas.jpg', '2026-12-17 10:00:00'),
(28, 3, 'Leather Penny Loafers', 'Leather penny loafers with a comfortable sole for formal occasions.', 345000.00, 214000.00, 10, 'prod_shoes_loafers.jpg', '2026-12-17 10:00:00'),
(29, 3, 'Comfort Strap Sandals', 'Strap sandals with soft cushioning for all-day walking.', 185000.00, 115000.00, 18, 'prod_shoes_sandals.jpg', '2026-12-17 10:00:00'),
(30, 3, 'Suede Ankle Boots', 'Suede ankle boots with a classic style for the rainy and cold season.', 425000.00, 264000.00, 0, 'prod_shoes_boots.jpg', '2026-12-17 10:00:00'),
(31, 4, 'Structured Tote Bag', 'Structured tote bag with roomy space for work and classes.', 315000.00, 195000.00, 13, 'prod_bags_tote.jpg', '2026-12-17 10:00:00'),
(32, 4, 'Mini Sling Bag', 'Compact sling bag with an adjustable strap for essentials.', 195000.00, 121000.00, 21, 'prod_bags_sling.jpg', '2026-12-17 10:00:00'),
(33, 4, 'Everyday Backpack', 'Everyday backpack with a laptop compartment and water-resistant fabric.', 275000.00, 170000.00, 5, 'prod_bags_backpack.jpg', '2026-12-17 10:00:00'),
(34, 5, 'Minimalist Wrist Watch', 'Minimalist wrist watch with a leather strap and a clean look.', 295000.00, 183000.00, 12, 'prod_acc_watch.jpg', '2026-12-17 10:00:00'),
(35, 5, 'Classic Baseball Cap', 'Classic cotton baseball cap for comfortable everyday wear.', 115000.00, 71000.00, 28, 'prod_acc_cap.jpg', '2026-12-17 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `image_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`image_id`, `product_id`, `image_name`) VALUES
(1, 1, 'women1_alt.jpeg'),
(2, 11, 'bags1_alt.jpeg'),
(3, 16, 'prod_women_dress_alt.jpg'),
(4, 17, 'prod_women_blouse_alt.jpg'),
(5, 18, 'prod_women_blazer_alt.jpg'),
(6, 19, 'prod_women_skirt_alt.jpg'),
(7, 20, 'prod_women_cardigan_alt.jpg'),
(8, 21, 'prod_women_set_alt.jpg'),
(9, 22, 'prod_men_shirt_alt.jpg'),
(10, 23, 'prod_men_tshirt_alt.jpg'),
(11, 24, 'prod_men_jacket_alt.jpg'),
(12, 25, 'prod_men_chinos_alt.jpg'),
(13, 26, 'prod_men_polo_alt.jpg'),
(14, 27, 'prod_shoes_canvas_alt.jpg'),
(15, 28, 'prod_shoes_loafers_alt.jpg'),
(16, 29, 'prod_shoes_sandals_alt.jpg'),
(17, 30, 'prod_shoes_boots_alt.jpg'),
(18, 31, 'prod_bags_tote_alt.jpg'),
(19, 32, 'prod_bags_sling_alt.jpg'),
(20, 33, 'prod_bags_backpack_alt.jpg'),
(21, 34, 'prod_acc_watch_alt.jpg'),
(22, 35, 'prod_acc_cap_alt.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `promotion_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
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

INSERT INTO `promotions` (`promotion_id`, `product_id`, `promotion_name`, `description`, `discount_type`, `discount_value`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 1, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(2, 2, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(3, 3, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(4, 5, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(5, 7, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(6, 11, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(7, 13, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-15 17:00:00'),
(8, 16, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(9, 17, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(10, 18, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(11, 22, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(12, 23, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(13, 27, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(14, 28, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(15, 31, 'New Season Fashion Sale', '15% off selected collections.', 'percentage', 15.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00'),
(16, 32, 'Payday Style Deal', 'Rp 30.000 off selected collections.', 'fixed', 30000.00, '2026-12-01', '2027-12-31', 'active', '2026-12-17 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `product_colors`
--

CREATE TABLE `product_colors` (
  `color_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `color_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_colors`
--

INSERT INTO `product_colors` (`color_id`, `product_id`, `color_name`) VALUES
(1, 1, 'Black'),
(2, 1, 'Cream'),
(3, 1, 'Navy'),
(4, 2, 'Black'),
(5, 2, 'White'),
(6, 2, 'Cream'),
(7, 3, 'Black'),
(8, 3, 'Cream'),
(9, 4, 'Black'),
(10, 4, 'Navy'),
(11, 5, 'Black'),
(12, 5, 'Navy'),
(13, 5, 'Grey'),
(14, 6, 'White'),
(15, 6, 'Black'),
(16, 6, 'Navy'),
(17, 7, 'Black'),
(18, 7, 'Grey'),
(19, 8, 'Black'),
(20, 8, 'White'),
(21, 9, 'Cream'),
(22, 9, 'Black'),
(23, 10, 'Black'),
(24, 10, 'White'),
(25, 11, 'Black'),
(26, 11, 'Brown'),
(27, 12, 'Brown'),
(28, 12, 'Black'),
(29, 12, 'Cream'),
(30, 13, 'Black'),
(31, 13, 'Brown'),
(32, 14, 'Gold'),
(33, 14, 'Silver'),
(34, 14, 'Black'),
(35, 15, 'Gold'),
(36, 15, 'Silver'),
(37, 16, 'Cream'),
(38, 16, 'Navy'),
(39, 16, 'Dusty Pink'),
(40, 17, 'White'),
(41, 17, 'Sage'),
(42, 17, 'Black'),
(43, 18, 'Charcoal'),
(44, 18, 'Beige'),
(45, 18, 'Navy'),
(46, 19, 'Black'),
(47, 19, 'Olive'),
(48, 19, 'Mocha'),
(49, 20, 'Cream'),
(50, 20, 'Dusty Pink'),
(51, 20, 'Grey'),
(52, 21, 'Emerald'),
(53, 21, 'Black'),
(54, 21, 'Champagne'),
(55, 22, 'White'),
(56, 22, 'Light Blue'),
(57, 22, 'Black'),
(58, 23, 'Black'),
(59, 23, 'White'),
(60, 23, 'Sand'),
(61, 24, 'Black'),
(62, 24, 'Olive'),
(63, 24, 'Navy'),
(64, 25, 'Khaki'),
(65, 25, 'Navy'),
(66, 25, 'Black'),
(67, 26, 'Navy'),
(68, 26, 'White'),
(69, 26, 'Maroon'),
(70, 27, 'White'),
(71, 27, 'Black'),
(72, 27, 'Navy'),
(73, 28, 'Brown'),
(74, 28, 'Black'),
(75, 29, 'Tan'),
(76, 29, 'Black'),
(77, 30, 'Taupe'),
(78, 30, 'Black'),
(79, 30, 'Brown'),
(80, 31, 'Tan'),
(81, 31, 'Black'),
(82, 31, 'Cream'),
(83, 32, 'Black'),
(84, 32, 'Brown'),
(85, 32, 'Cream'),
(86, 33, 'Black'),
(87, 33, 'Grey'),
(88, 33, 'Navy'),
(89, 34, 'Silver'),
(90, 34, 'Gold'),
(91, 34, 'Black'),
(92, 35, 'Black'),
(93, 35, 'Navy'),
(94, 35, 'Beige');

-- --------------------------------------------------------

--
-- Table structure for table `product_color_images`
--

CREATE TABLE `product_color_images` (
  `color_image_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `color_name` varchar(50) NOT NULL,
  `image_name` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_color_images`
--

INSERT INTO `product_color_images` (`color_image_id`, `product_id`, `color_name`, `image_name`, `sort_order`) VALUES
(1, 1, 'Black', 'women1_black.jpg', 1),
(2, 1, 'Cream', 'women1.jpeg', 1),
(3, 1, 'Cream', 'women1_alt.jpeg', 2),
(4, 1, 'Navy', 'women1_navy.jpg', 1),
(5, 2, 'Black', 'women2_black.jpg', 1),
(6, 2, 'White', 'women2_white.jpg', 1),
(7, 2, 'Cream', 'women2_cream.jpg', 1),
(8, 3, 'Black', 'women3_black.jpg', 1),
(9, 3, 'Cream', 'women3_cream.jpg', 1),
(10, 4, 'Black', 'women4_black.jpg', 1),
(11, 4, 'Navy', 'women4_navy.jpg', 1),
(12, 5, 'Black', 'men1.jpeg', 1),
(13, 5, 'Navy', 'men1_navy.jpg', 1),
(14, 5, 'Grey', 'men1_grey.jpg', 1),
(15, 6, 'White', 'men2_white.jpg', 1),
(16, 6, 'Black', 'men2_black.jpg', 1),
(17, 6, 'Navy', 'men2_navy.jpg', 1),
(18, 7, 'Black', 'men3.jpeg', 1),
(19, 7, 'Grey', 'men3_grey.jpg', 1),
(20, 8, 'Black', 'shoes1.jpeg', 1),
(21, 8, 'White', 'shoes1_white.jpg', 1),
(22, 9, 'Cream', 'shoes2.jpeg', 1),
(23, 9, 'Black', 'shoes2_black.jpg', 1),
(24, 10, 'Black', 'shoes3.jpeg', 1),
(25, 10, 'White', 'shoes3_white.jpg', 1),
(26, 11, 'Black', 'bags1.jpeg', 1),
(27, 11, 'Black', 'bags1_alt.jpeg', 2),
(28, 11, 'Brown', 'bags1_brown.jpg', 1),
(29, 12, 'Brown', 'bags2_brown.jpg', 1),
(30, 12, 'Black', 'bags2_black.jpg', 1),
(31, 12, 'Cream', 'bags2_cream.jpg', 1),
(32, 13, 'Black', 'bags3.jpeg', 1),
(33, 13, 'Brown', 'bags3_brown.jpg', 1),
(34, 14, 'Gold', 'accessories1_gold.jpg', 1),
(35, 14, 'Silver', 'accessories1_silver.jpg', 1),
(36, 14, 'Black', 'accessories1.jpeg', 1),
(37, 15, 'Gold', 'accessories2.jpeg', 1),
(38, 15, 'Silver', 'accessories2_silver.jpg', 1),
(39, 16, 'Cream', 'prod_women_dress.jpg', 1),
(40, 16, 'Cream', 'prod_women_dress_alt.jpg', 2),
(41, 16, 'Navy', 'prod_women_dress_navy.jpg', 1),
(42, 16, 'Dusty Pink', 'prod_women_dress_dusty_pink.jpg', 1),
(43, 17, 'White', 'prod_women_blouse_white.jpg', 1),
(44, 17, 'Sage', 'prod_women_blouse.jpg', 1),
(45, 17, 'Sage', 'prod_women_blouse_alt.jpg', 2),
(46, 17, 'Black', 'prod_women_blouse_black.jpg', 1),
(47, 18, 'Charcoal', 'prod_women_blazer.jpg', 1),
(48, 18, 'Charcoal', 'prod_women_blazer_alt.jpg', 2),
(49, 18, 'Beige', 'prod_women_blazer_beige.jpg', 1),
(50, 18, 'Navy', 'prod_women_blazer_navy.jpg', 1),
(51, 19, 'Black', 'prod_women_skirt_black.jpg', 1),
(52, 19, 'Olive', 'prod_women_skirt_olive.jpg', 1),
(53, 19, 'Mocha', 'prod_women_skirt.jpg', 1),
(54, 19, 'Mocha', 'prod_women_skirt_alt.jpg', 2),
(55, 20, 'Cream', 'prod_women_cardigan.jpg', 1),
(56, 20, 'Cream', 'prod_women_cardigan_alt.jpg', 2),
(57, 20, 'Dusty Pink', 'prod_women_cardigan_dusty_pink.jpg', 1),
(58, 20, 'Grey', 'prod_women_cardigan_grey.jpg', 1),
(59, 21, 'Emerald', 'prod_women_set.jpg', 1),
(60, 21, 'Emerald', 'prod_women_set_alt.jpg', 2),
(61, 21, 'Black', 'prod_women_set_black.jpg', 1),
(62, 21, 'Champagne', 'prod_women_set_champagne.jpg', 1),
(63, 22, 'White', 'prod_men_shirt_white.jpg', 1),
(64, 22, 'Light Blue', 'prod_men_shirt.jpg', 1),
(65, 22, 'Light Blue', 'prod_men_shirt_alt.jpg', 2),
(66, 22, 'Black', 'prod_men_shirt_black.jpg', 1),
(67, 23, 'Black', 'prod_men_tshirt.jpg', 1),
(68, 23, 'Black', 'prod_men_tshirt_alt.jpg', 2),
(69, 23, 'White', 'prod_men_tshirt_white.jpg', 1),
(70, 23, 'Sand', 'prod_men_tshirt_sand.jpg', 1),
(71, 24, 'Black', 'prod_men_jacket_black.jpg', 1),
(72, 24, 'Olive', 'prod_men_jacket.jpg', 1),
(73, 24, 'Olive', 'prod_men_jacket_alt.jpg', 2),
(74, 24, 'Navy', 'prod_men_jacket_navy.jpg', 1),
(75, 25, 'Khaki', 'prod_men_chinos.jpg', 1),
(76, 25, 'Khaki', 'prod_men_chinos_alt.jpg', 2),
(77, 25, 'Navy', 'prod_men_chinos_navy.jpg', 1),
(78, 25, 'Black', 'prod_men_chinos_black.jpg', 1),
(79, 26, 'Navy', 'prod_men_polo.jpg', 1),
(80, 26, 'Navy', 'prod_men_polo_alt.jpg', 2),
(81, 26, 'White', 'prod_men_polo_white.jpg', 1),
(82, 26, 'Maroon', 'prod_men_polo_maroon.jpg', 1),
(83, 27, 'White', 'prod_shoes_canvas.jpg', 1),
(84, 27, 'White', 'prod_shoes_canvas_alt.jpg', 2),
(85, 27, 'Black', 'prod_shoes_canvas_black.jpg', 1),
(86, 27, 'Navy', 'prod_shoes_canvas_navy.jpg', 1),
(87, 28, 'Brown', 'prod_shoes_loafers.jpg', 1),
(88, 28, 'Brown', 'prod_shoes_loafers_alt.jpg', 2),
(89, 28, 'Black', 'prod_shoes_loafers_black.jpg', 1),
(90, 29, 'Tan', 'prod_shoes_sandals.jpg', 1),
(91, 29, 'Tan', 'prod_shoes_sandals_alt.jpg', 2),
(92, 29, 'Black', 'prod_shoes_sandals_black.jpg', 1),
(93, 30, 'Taupe', 'prod_shoes_boots.jpg', 1),
(94, 30, 'Taupe', 'prod_shoes_boots_alt.jpg', 2),
(95, 30, 'Black', 'prod_shoes_boots_black.jpg', 1),
(96, 30, 'Brown', 'prod_shoes_boots_brown.jpg', 1),
(97, 31, 'Tan', 'prod_bags_tote.jpg', 1),
(98, 31, 'Tan', 'prod_bags_tote_alt.jpg', 2),
(99, 31, 'Black', 'prod_bags_tote_black.jpg', 1),
(100, 31, 'Cream', 'prod_bags_tote_cream.jpg', 1),
(101, 32, 'Black', 'prod_bags_sling.jpg', 1),
(102, 32, 'Black', 'prod_bags_sling_alt.jpg', 2),
(103, 32, 'Brown', 'prod_bags_sling_brown.jpg', 1),
(104, 32, 'Cream', 'prod_bags_sling_cream.jpg', 1),
(105, 33, 'Black', 'prod_bags_backpack_black.jpg', 1),
(106, 33, 'Grey', 'prod_bags_backpack_grey.jpg', 1),
(107, 33, 'Navy', 'prod_bags_backpack.jpg', 1),
(108, 33, 'Navy', 'prod_bags_backpack_alt.jpg', 2),
(109, 34, 'Silver', 'prod_acc_watch.jpg', 1),
(110, 34, 'Silver', 'prod_acc_watch_alt.jpg', 2),
(111, 34, 'Gold', 'prod_acc_watch_gold.jpg', 1),
(112, 34, 'Black', 'prod_acc_watch_black.jpg', 1),
(113, 35, 'Black', 'prod_acc_cap.jpg', 1),
(114, 35, 'Black', 'prod_acc_cap_alt.jpg', 2),
(115, 35, 'Navy', 'prod_acc_cap_navy.jpg', 1),
(116, 35, 'Beige', 'prod_acc_cap_beige.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `variant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(20) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`variant_id`, `product_id`, `size`, `price`, `stock`) VALUES
(1, 1, 'S', 250000.00, 6), (2, 1, 'M', 260000.00, 3), (3, 1, 'L', 270000.00, 3), (4, 1, 'XL', 280000.00, 3),
(5, 2, 'S', 180000.00, 6), (6, 2, 'M', 190000.00, 3), (7, 2, 'L', 200000.00, 3), (8, 2, 'XL', 210000.00, 3),
(9, 3, 'S', 220000.00, 6), (10, 3, 'M', 230000.00, 3), (11, 3, 'L', 240000.00, 3), (12, 3, 'XL', 250000.00, 3),
(13, 4, 'S', 200000.00, 6), (14, 4, 'M', 210000.00, 3), (15, 4, 'L', 220000.00, 3), (16, 4, 'XL', 230000.00, 3),
(17, 5, 'S', 200000.00, 6), (18, 5, 'M', 210000.00, 3), (19, 5, 'L', 220000.00, 3), (20, 5, 'XL', 230000.00, 3),
(21, 6, 'S', 150000.00, 6), (22, 6, 'M', 160000.00, 3), (23, 6, 'L', 170000.00, 3), (24, 6, 'XL', 180000.00, 3),
(25, 7, 'S', 350000.00, 6), (26, 7, 'M', 360000.00, 3), (27, 7, 'L', 370000.00, 3), (28, 7, 'XL', 380000.00, 3),
(29, 8, 'S', 250000.00, 0), (30, 8, 'M', 260000.00, 0), (31, 8, 'L', 270000.00, 0), (32, 8, 'XL', 280000.00, 0),
(33, 9, 'S', 280000.00, 6), (34, 9, 'M', 290000.00, 3), (35, 9, 'L', 300000.00, 3), (36, 9, 'XL', 310000.00, 3),
(37, 10, 'S', 230000.00, 2), (38, 10, 'M', 240000.00, 1), (39, 10, 'L', 250000.00, 1), (40, 10, 'XL', 260000.00, 1),
(41, 11, 'S', 300000.00, 6), (42, 11, 'M', 310000.00, 3), (43, 11, 'L', 320000.00, 3), (44, 11, 'XL', 330000.00, 3),
(45, 12, 'S', 280000.00, 6), (46, 12, 'M', 290000.00, 3), (47, 12, 'L', 300000.00, 3), (48, 12, 'XL', 310000.00, 3),
(49, 13, 'S', 350000.00, 6), (50, 13, 'M', 360000.00, 3), (51, 13, 'L', 370000.00, 3), (52, 13, 'XL', 380000.00, 3),
(53, 14, 'S', 180000.00, 6), (54, 14, 'M', 190000.00, 3), (55, 14, 'L', 200000.00, 3), (56, 14, 'XL', 210000.00, 3),
(57, 15, 'S', 200000.00, 6), (58, 15, 'M', 210000.00, 3), (59, 15, 'L', 220000.00, 3), (60, 15, 'XL', 230000.00, 3),
(61, 16, 'S', 275000.00, 6),
(62, 16, 'M', 285000.00, 4),
(63, 16, 'L', 295000.00, 4),
(64, 16, 'XL', 305000.00, 4),
(65, 17, 'S', 195000.00, 7),
(66, 17, 'M', 205000.00, 5),
(67, 17, 'L', 215000.00, 5),
(68, 17, 'XL', 225000.00, 5),
(69, 18, 'S', 385000.00, 3),
(70, 18, 'M', 395000.00, 3),
(71, 18, 'L', 405000.00, 3),
(72, 18, 'XL', 415000.00, 3),
(73, 19, 'S', 215000.00, 5),
(74, 19, 'M', 225000.00, 5),
(75, 19, 'L', 235000.00, 5),
(76, 19, 'XL', 245000.00, 5),
(77, 20, 'S', 185000.00, 7),
(78, 20, 'M', 195000.00, 6),
(79, 20, 'L', 205000.00, 6),
(80, 20, 'XL', 215000.00, 6),
(81, 21, 'S', 320000.00, 1),
(82, 21, 'M', 330000.00, 1),
(83, 21, 'L', 340000.00, 1),
(84, 21, 'XL', 350000.00, 1),
(85, 22, 'S', 245000.00, 5),
(86, 22, 'M', 255000.00, 5),
(87, 22, 'L', 265000.00, 5),
(88, 22, 'XL', 275000.00, 5),
(89, 23, 'S', 135000.00, 9),
(90, 23, 'M', 145000.00, 7),
(91, 23, 'L', 155000.00, 7),
(92, 23, 'XL', 165000.00, 7),
(93, 24, 'S', 395000.00, 5),
(94, 24, 'M', 405000.00, 2),
(95, 24, 'L', 415000.00, 2),
(96, 24, 'XL', 425000.00, 2),
(97, 25, 'S', 225000.00, 4),
(98, 25, 'M', 235000.00, 4),
(99, 25, 'L', 245000.00, 4),
(100, 25, 'XL', 255000.00, 4),
(101, 26, 'S', 175000.00, 6),
(102, 26, 'M', 185000.00, 6),
(103, 26, 'L', 195000.00, 6),
(104, 26, 'XL', 205000.00, 6),
(105, 27, '38', 265000.00, 6),
(106, 27, '39', 275000.00, 2),
(107, 27, '40', 285000.00, 2),
(108, 27, '41', 295000.00, 2),
(109, 27, '42', 305000.00, 2),
(110, 28, '38', 345000.00, 2),
(111, 28, '39', 355000.00, 2),
(112, 28, '40', 365000.00, 2),
(113, 28, '41', 375000.00, 2),
(114, 28, '42', 385000.00, 2),
(115, 29, '38', 185000.00, 6),
(116, 29, '39', 195000.00, 3),
(117, 29, '40', 205000.00, 3),
(118, 29, '41', 215000.00, 3),
(119, 29, '42', 225000.00, 3),
(120, 30, '38', 425000.00, 0),
(121, 30, '39', 435000.00, 0),
(122, 30, '40', 445000.00, 0),
(123, 30, '41', 455000.00, 0),
(124, 30, '42', 465000.00, 0),
(125, 31, 'One Size', 315000.00, 13),
(126, 32, 'One Size', 195000.00, 21),
(127, 33, 'Medium', 275000.00, 5),
(128, 34, 'One Size', 295000.00, 12),
(129, 35, 'One Size', 115000.00, 28);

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
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `review_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `fit_score` enum('small','true','large') NOT NULL DEFAULT 'true',
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_reviews`
--

INSERT INTO `product_reviews` (`review_id`, `product_id`, `user_id`, `rating`, `fit_score`, `comment`, `created_at`) VALUES
(1, 1, 2, 5, 'true', 'Soft fabric and clean stitching. Size M fits comfortably without feeling tight.', '2026-12-16 10:15:00'),
(2, 16, 2, 5, 'true', 'The floral print looks even nicer in person and the midi length is just right.', '2026-12-17 11:30:00'),
(3, 16, 3, 4, 'small', 'Lovely silhouette, though the waist runs slightly snug—consider sizing up if between sizes.', '2026-12-17 14:20:00'),
(4, 22, 3, 5, 'true', 'Breathable cotton oxford shirt that holds its collar shape well for office wear.', '2026-12-17 16:45:00');

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `wishlist_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(1, 'WELCOME10', '10% off for new customers (min. purchase Rp 150.000).', 'percentage', 10.00, 150000.00, '2026-12-01', '2027-12-31', 100, 'active', '2026-12-15 17:00:00'),
(2, 'HEMAT25K', 'Rp 25.000 off (min. purchase Rp 200.000).', 'fixed', 25000.00, 200000.00, '2026-12-01', '2027-12-31', 50, 'active', '2026-12-15 17:00:00');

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

ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `order_status_logs_order_id` (`order_id`);

ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

ALTER TABLE `product_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `product_colors`
  ADD PRIMARY KEY (`color_id`),
  ADD UNIQUE KEY `product_color` (`product_id`,`color_name`);

ALTER TABLE `product_color_images`
  ADD PRIMARY KEY (`color_image_id`),
  ADD KEY `idx_product_color_images_lookup` (`product_id`,`color_name`,`sort_order`);

ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`variant_id`),
  ADD UNIQUE KEY `product_size` (`product_id`,`size`);

ALTER TABLE `promotions`
  ADD PRIMARY KEY (`promotion_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`voucher_id`),
  ADD UNIQUE KEY `voucher_code` (`voucher_code`);

ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD UNIQUE KEY `uq_review_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_reviews_product` (`product_id`);

ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `uq_wishlist_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_wishlist_product` (`product_id`);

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
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

ALTER TABLE `product_images`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

ALTER TABLE `product_colors`
  MODIFY `color_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

ALTER TABLE `product_color_images`
  MODIFY `color_image_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

ALTER TABLE `product_variants`
  MODIFY `variant_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

ALTER TABLE `promotions`
  MODIFY `promotion_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `vouchers`
  MODIFY `voucher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `product_reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `wishlists`
  MODIFY `wishlist_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `order_status_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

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

ALTER TABLE `product_colors`
  ADD CONSTRAINT `product_colors_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

ALTER TABLE `product_color_images`
  ADD CONSTRAINT `product_color_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

ALTER TABLE `order_status_logs`
  ADD CONSTRAINT `order_status_logs_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

ALTER TABLE `product_variants`
  ADD CONSTRAINT `product_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

ALTER TABLE `product_reviews`
  ADD CONSTRAINT `product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
