-- Fashionia v9 Migration Script (for databases that already ran v8)
-- Adds per-size stock to product_variants and backfills it from products.stock.
-- The existing products.stock stays as the aggregate of all size variants.

ALTER TABLE `product_variants`
  ADD COLUMN `stock` INT(11) NOT NULL DEFAULT 0 AFTER `price`;

-- Split each product's stock evenly across its variants.
-- The remainder goes to the first variant (lowest variant_id).
UPDATE `product_variants` pv
JOIN (
  SELECT `product_id`, COUNT(*) AS variant_count, MIN(`variant_id`) AS first_variant_id
  FROM `product_variants`
  GROUP BY `product_id`
) agg ON pv.`product_id` = agg.`product_id`
JOIN `products` p ON p.`product_id` = pv.`product_id`
SET pv.`stock` = FLOOR(p.`stock` / agg.variant_count)
  + IF(pv.`variant_id` = agg.first_variant_id, p.`stock` % agg.variant_count, 0);
