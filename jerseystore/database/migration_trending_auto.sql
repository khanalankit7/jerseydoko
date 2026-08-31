-- Run once: stop using manual product_category rows for “trending” (trending is order-based in the app).
USE jerseydoko;

DELETE pc FROM product_category pc
INNER JOIN categories c ON c.id = pc.category_id
WHERE c.slug = 'trending';

UPDATE categories
SET description = 'Ranked automatically by how many times each jersey has been ordered. No manual assignment.'
WHERE slug = 'trending';
