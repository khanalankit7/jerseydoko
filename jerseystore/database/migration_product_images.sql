-- Run once in phpMyAdmin or: mysql -u root jerseydoko < database/migration_product_images.sql
-- Adds multi-image support for products (admin uploads go to uploads/products/).

USE jerseydoko;

CREATE TABLE IF NOT EXISTS product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  KEY idx_pi_product_sort (product_id, sort_order)
) ENGINE=InnoDB;

-- One gallery row per existing product (cover = storefront image).
INSERT INTO product_images (product_id, path, sort_order)
SELECT id, image, 0 FROM products p
WHERE NOT EXISTS (
  SELECT 1 FROM product_images pi WHERE pi.product_id = p.id
);
