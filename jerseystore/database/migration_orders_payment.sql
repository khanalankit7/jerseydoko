-- Payment method on orders (COD, eSewa, bank transfer). Run once on existing databases.
USE jerseydoko;

ALTER TABLE orders
  ADD COLUMN payment_method VARCHAR(32) NOT NULL DEFAULT 'cod' AFTER total;
