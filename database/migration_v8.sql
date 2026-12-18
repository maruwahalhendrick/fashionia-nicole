-- Fashionia v8 Migration Script (for databases that already ran v7)
-- Makes English the primary catalog language by translating seeded product,
-- promotion, and voucher descriptions, plus the order status log backfill note.

UPDATE `products` SET `description` = 'Midi dress with a floral print and soft cut, suited to casual and semi-formal occasions.' WHERE `product_id` = 16;
UPDATE `products` SET `description` = 'Lightweight, breathable linen-blend blouse for everyday wear.' WHERE `product_id` = 17;
UPDATE `products` SET `description` = 'Neatly tailored women''s blazer for a professional look.' WHERE `product_id` = 18;
UPDATE `products` SET `description` = 'Pleated midi skirt that pairs easily with your favorite tops.' WHERE `product_id` = 19;
UPDATE `products` SET `description` = 'Ribbed knit cardigan, comfortable for cool weather.' WHERE `product_id` = 20;
UPDATE `products` SET `description` = 'Satin blouse and trousers set with an elegant silhouette.' WHERE `product_id` = 21;
UPDATE `products` SET `description` = 'Premium cotton oxford shirt for work and formal events.' WHERE `product_id` = 22;
UPDATE `products` SET `description` = 'Heavyweight crew-neck T-shirt that is comfortable and holds its shape.' WHERE `product_id` = 23;
UPDATE `products` SET `description` = 'Men''s bomber jacket with a light fabric and modern cut.' WHERE `product_id` = 24;
UPDATE `products` SET `description` = 'Neat slim-fit chino trousers for casual and work styles.' WHERE `product_id` = 25;
UPDATE `products` SET `description` = 'Pique polo shirt with a neat collar and breathable fabric.' WHERE `product_id` = 26;
UPDATE `products` SET `description` = 'Lightweight low-top canvas sneakers for daily wear.' WHERE `product_id` = 27;
UPDATE `products` SET `description` = 'Leather penny loafers with a comfortable sole for formal occasions.' WHERE `product_id` = 28;
UPDATE `products` SET `description` = 'Strap sandals with soft cushioning for all-day walking.' WHERE `product_id` = 29;
UPDATE `products` SET `description` = 'Suede ankle boots with a classic style for the rainy and cold season.' WHERE `product_id` = 30;
UPDATE `products` SET `description` = 'Structured tote bag with roomy space for work and classes.' WHERE `product_id` = 31;
UPDATE `products` SET `description` = 'Compact sling bag with an adjustable strap for essentials.' WHERE `product_id` = 32;
UPDATE `products` SET `description` = 'Everyday backpack with a laptop compartment and water-resistant fabric.' WHERE `product_id` = 33;
UPDATE `products` SET `description` = 'Minimalist wrist watch with a leather strap and a clean look.' WHERE `product_id` = 34;
UPDATE `products` SET `description` = 'Classic cotton baseball cap for comfortable everyday wear.' WHERE `product_id` = 35;

UPDATE `promotions` SET `description` = '15% off selected collections.'
WHERE `description` = 'Diskon 15% untuk koleksi pilihan.';
UPDATE `promotions` SET `description` = 'Rp 30.000 off selected collections.'
WHERE `description` = 'Potongan langsung Rp 30.000 untuk koleksi pilihan.';

UPDATE `vouchers` SET `description` = '10% off for new customers (min. purchase Rp 150.000).'
WHERE `voucher_code` = 'WELCOME10';
UPDATE `vouchers` SET `description` = 'Rp 25.000 off (min. purchase Rp 200.000).'
WHERE `voucher_code` = 'HEMAT25K';

UPDATE `order_status_logs` SET `note` = 'Order created.'
WHERE `note` = 'Status awal pesanan';
