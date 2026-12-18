-- Fashionia v12 Migration Script (for databases that already ran v11)
-- Adds product_reviews table with star rating and apparel fit_score (small/true/large).

CREATE TABLE IF NOT EXISTS `product_reviews` (
  `review_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `fit_score` enum('small','true','large') NOT NULL DEFAULT 'true',
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_review_user_product` (`user_id`, `product_id`),
  KEY `idx_reviews_product` (`product_id`),
  CONSTRAINT `product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `product_reviews` (`product_id`, `user_id`, `rating`, `fit_score`, `comment`, `created_at`) VALUES
(1, 2, 5, 'true', 'Soft fabric and clean stitching. Size M fits comfortably without feeling tight.', '2026-12-16 10:15:00'),
(16, 2, 5, 'true', 'The floral print looks even nicer in person and the midi length is just right.', '2026-12-17 11:30:00'),
(16, 3, 4, 'small', 'Lovely silhouette, though the waist runs slightly snug—consider sizing up if between sizes.', '2026-12-17 14:20:00'),
(22, 3, 5, 'true', 'Breathable cotton oxford shirt that holds its collar shape well for office wear.', '2026-12-17 16:45:00');
