-- Jersey Doko ecommerce schema for MySQL (XAMPP)
-- Import via phpMyAdmin or: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS jerseydoko CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jerseydoko;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS order_status_events;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS admin_settings;
DROP TABLE IF EXISTS product_category;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(64) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(500) DEFAULT NULL,
  banner_image VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  image VARCHAR(255) NOT NULL,
  stock_qty INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  KEY idx_pi_product_sort (product_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE product_category (
  product_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, category_id),
  CONSTRAINT fk_pc_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE admin_settings (
  setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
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

INSERT INTO admin_settings (setting_key, setting_value) VALUES
('revenue_goal_next_month', '0'),
('units_goal_next_month', '0');

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_code CHAR(6) NOT NULL,
  customer_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  address VARCHAR(500) NOT NULL,
  customer_id INT UNSIGNED NULL,
  total DECIMAL(12,2) NOT NULL,
  payment_method VARCHAR(32) NOT NULL DEFAULT 'cod',
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  is_test_order TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_orders_tracking (tracking_code),
  KEY idx_orders_customer_id (customer_id),
  CONSTRAINT fk_o_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB;

CREATE TABLE order_status_events (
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

INSERT INTO categories (slug, name, description, banner_image, sort_order) VALUES
('best-selling', 'Best Selling', 'Explore our most popular jerseys, loved by fans all over the world.', 'banner2.jpg', 1),
('trending', 'Trending', 'Ranked automatically by how many times each jersey has been ordered. No manual assignment.', 'banner3.jpg', 2),
('retro', 'Retro Kits', 'Throwback to the classic designs. Relive the golden moments in football history.', 'banner4.jpg', 3),
('jerseys-in-stock', 'Jerseys in Stock', 'Ready to ship! Get your favorite jerseys immediately from our stocked collection.', 'banner5.jpg', 4);

INSERT INTO products (name, description, price, image, stock_qty) VALUES
('Man United 2007/08 UCL Final Ronaldo KIT', 'Celebrate Ronaldo''s 2007/08 UCL glory with this premium Manchester United Final Jersey – Rs.1850 with Free Delivery across Nepal.', 1850.00, 'retro1.jpg', 12),
('Classic Retro Kit – Red Devil Edition', 'High-quality fan jersey with stitched details and breathable fabric.', 1750.00, 'retro2.jpg', 10),
('Retro Heritage Home Shirt', 'Vintage-inspired design for everyday wear and match days.', 1650.00, 'retro3.jpg', 8),
('Retro Collector''s Fourth Kit', 'Limited-style retro look with bold accents.', 1799.00, 'retro4.jpg', 6),
('Trending Club Away Jersey', 'This season''s standout away colors – lightweight and durable.', 1699.00, 'jersey4.jpg', 0),
('Trending National Training Jersey', 'Moisture-wicking fabric, perfect for training or casual wear.', 1599.00, 'jersey5.jpg', 15),
('Trending Matchday Authentic', 'Slim fit match jersey with premium crest application.', 1899.00, 'jersey6.jpg', 9),
('Retro Throwback Home', 'Classic stripes and embroidered badge.', 1725.00, 'jersey7.jpg', 11),
('Retro European Nights Edition', 'Inspired by iconic European nights.', 1849.00, 'jersey8.jpg', 7),
('Retro Golden Era Shirt', 'Soft fabric with retro collar detail.', 1699.00, 'jersey9.jpg', 10),
('Retro Limited Archive Kit', 'Archive-inspired graphics and numbering.', 1999.00, 'jersey10.jpg', 5);

INSERT INTO product_images (product_id, path, sort_order)
SELECT id, image, 0 FROM products;

-- Trending section uses order totals only (no rows for trending category_id).
INSERT INTO product_category (product_id, category_id) VALUES
(1, 1), (1, 3),
(2, 1), (2, 3),
(3, 1), (3, 3),
(4, 1), (4, 3),
(5, 4),
(8, 3), (8, 4),
(9, 3), (9, 4),
(10, 3), (10, 4),
(11, 4);
