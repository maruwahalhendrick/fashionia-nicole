-- Fashionia v7 Migration Script (for databases that already ran v6)
-- Adds static shipping, tracking number/courier, payment proof, and order status logs.

ALTER TABLE `orders`
  ADD COLUMN `shipping_method` varchar(50) NOT NULL DEFAULT 'pickup' AFTER `discount_amount`,
  ADD COLUMN `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `shipping_method`,
  ADD COLUMN `tracking_number` varchar(100) DEFAULT NULL AFTER `order_status`,
  ADD COLUMN `courier` varchar(50) DEFAULT NULL AFTER `tracking_number`;

ALTER TABLE `payments`
  ADD COLUMN `proof_image` varchar(255) DEFAULT NULL AFTER `payment_date`;

CREATE TABLE IF NOT EXISTS `order_status_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `status` varchar(30) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `order_status_logs_order_id` (`order_id`),
  CONSTRAINT `order_status_logs_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Backfill one log entry for existing orders so timelines are never empty.
INSERT INTO `order_status_logs` (`order_id`, `status`, `note`, `created_at`)
SELECT o.order_id, o.order_status, 'Status awal pesanan', o.created_at
FROM orders o
WHERE NOT EXISTS (SELECT 1 FROM order_status_logs l WHERE l.order_id = o.order_id);
