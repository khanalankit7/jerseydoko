-- Use this only if your `orders` table was created before `tracking_code` existed.
USE jerseydoko;

ALTER TABLE orders ADD COLUMN tracking_code CHAR(6) NULL DEFAULT NULL AFTER id;

-- Assign a unique 6-digit code per row (run in phpMyAdmin; repeat for each id if needed).
-- Example: UPDATE orders SET tracking_code = '482913' WHERE id = 1 AND tracking_code IS NULL;

CREATE UNIQUE INDEX uq_orders_tracking ON orders (tracking_code);

-- After every row has a unique code:
-- ALTER TABLE orders MODIFY tracking_code CHAR(6) NOT NULL;
