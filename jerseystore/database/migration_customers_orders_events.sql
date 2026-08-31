-- Add customer accounts + order status history (for customer activity).
-- Run on existing database `jerseydoko`.
USE jerseydoko;

-- Customers table (storefront accounts)
CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(40) NOT NULL,
  address VARCHAR(500) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_banned TINYINT(1) NOT NULL DEFAULT 0,
  ban_reason VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Link orders to customer accounts (optional)
-- Note: If customer accounts were introduced after orders already existed,
-- this stays NULL until a matching customer is created.
ALTER TABLE orders
  ADD COLUMN customer_id INT UNSIGNED NULL AFTER address,
  ADD COLUMN is_test_order TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
  ADD INDEX idx_orders_customer_id (customer_id),
  ADD CONSTRAINT fk_o_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL;

-- Order status history (admin updates -> customer timeline)
CREATE TABLE IF NOT EXISTS order_status_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  event_type VARCHAR(32) NOT NULL DEFAULT 'status_updated',
  from_status VARCHAR(32) NULL,
  to_status VARCHAR(32) NOT NULL,
  changed_by VARCHAR(64) NOT NULL DEFAULT 'admin',
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ose_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  KEY idx_ose_order_changed_at (order_id, changed_at),
  KEY idx_ose_order_to_status (order_id, to_status)
) ENGINE=InnoDB;

-- Optional backfill: if customers exist with matching email already,
-- link those old orders to the customer account.
UPDATE orders o
JOIN customers c ON c.email = o.email
SET o.customer_id = c.id
WHERE o.customer_id IS NULL;

