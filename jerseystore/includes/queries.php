<?php

declare(strict_types=1);

/**
 * @return list<array<string, mixed>>
 */
function fetch_categories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, slug, name, description, banner_image FROM categories ORDER BY sort_order ASC, id ASC');

    return $stmt->fetchAll();
}

/**
 * @return list<array<string, mixed>>
 */
function fetch_products_for_category(PDO $pdo, int $categoryId): array
{
    $sql = 'SELECT p.id, p.name, p.description, p.price, p.image, p.stock_qty
            FROM products p
            INNER JOIN product_category pc ON pc.product_id = p.id
            WHERE pc.category_id = :cid AND p.is_active = 1
            ORDER BY p.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['cid' => $categoryId]);

    return $stmt->fetchAll();
}

/**
 * Trending = products ranked by total quantity sold (order_items), excluding manual category links.
 *
 * @return list<array<string, mixed>>
 */
function fetch_trending_products_by_orders(PDO $pdo, int $limit = 12): array
{
    $limit = max(1, min(48, $limit));
    /* Subquery avoids ONLY_FULL_GROUP_BY issues on some MySQL installs. */
    $sql = "SELECT p.id, p.name, p.description, p.price, p.image, p.stock_qty,
                   COALESCE(s.sold_qty, 0) AS order_qty
            FROM products p
            LEFT JOIN (
                SELECT product_id, SUM(qty) AS sold_qty
                FROM order_items
                GROUP BY product_id
            ) s ON s.product_id = p.id
            WHERE p.is_active = 1
            ORDER BY order_qty DESC, p.name ASC
            LIMIT {$limit}";
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

/**
 * @return list<array{id: int, name: string}>
 */
function fetch_all_products_for_admin(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name FROM products WHERE is_active = 1 ORDER BY name ASC');

    return $stmt->fetchAll();
}

/**
 * @return list<int>
 */
function fetch_product_ids_for_category(PDO $pdo, int $categoryId): array
{
    $stmt = $pdo->prepare('SELECT product_id FROM product_category WHERE category_id = :cid');
    $stmt->execute(['cid' => $categoryId]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    return array_map('intval', $rows);
}

/**
 * @param array<int|string, int|string> $cart product_id => qty
 * @return list<array<string, mixed>>
 */
function fetch_cart_lines(PDO $pdo, array $cart): array
{
    if ($cart === []) {
        return [];
    }
    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT id, name, price, image, stock_qty FROM products WHERE id IN ($placeholders) AND is_active = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();
    $byId = [];
    foreach ($rows as $row) {
        $byId[(int) $row['id']] = $row;
    }
    $lines = [];
    foreach ($cart as $pid => $qty) {
        $pid = (int) $pid;
        $q = (int) $qty;
        if ($q < 1 || !isset($byId[$pid])) {
            continue;
        }
        $p = $byId[$pid];
        $lines[] = [
            'product_id' => $pid,
            'name' => $p['name'],
            'price' => (float) $p['price'],
            'image' => $p['image'],
            'stock_qty' => (int) $p['stock_qty'],
            'qty' => $q,
        ];
    }

    return $lines;
}

/**
 * @return array<string, mixed>|null
 */
function fetch_product_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, description, price, image, stock_qty FROM products WHERE id = :id AND is_active = 1 LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * @return array{orders_total: int, revenue: float, pending: int, low_stock: int, products_active: int}
 */
function admin_fetch_dashboard_stats(PDO $pdo): array
{
    $orders_total = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $revenue = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $pending = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $low_stock = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_qty > 0 AND stock_qty <= 5')->fetchColumn();
    $products_active = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();

    return [
        'orders_total' => $orders_total,
        'revenue' => $revenue,
        'pending' => $pending,
        'low_stock' => $low_stock,
        'products_active' => $products_active,
    ];
}

function admin_get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM admin_settings WHERE setting_key = :k LIMIT 1');
    $stmt->execute(['k' => $key]);
    $v = $stmt->fetchColumn();

    return $v !== false ? (string) $v : $default;
}

function admin_set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO admin_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute(['k' => $key, 'v' => $value]);
}

/**
 * Dashboard KPIs: today, this month, cancellation, pipeline, goals, comparisons.
 *
 * @return array{
 *   today: array{orders: int, revenue: float},
 *   yesterday: array{orders: int, revenue: float},
 *   this_month: array{orders: int, revenue: float, units_sold: int, avg_order_value: float, customers: int},
 *   this_month_label: string,
 *   cancellation: array{
 *     all_time: array{cancelled: int, orders: int, rate_pct: float},
 *     this_month: array{cancelled: int, orders: int, rate_pct: float},
 *     avg_rate_last_6_months_pct: float,
 *     avg_cancelled_order_value: float
 *   },
 *   pipeline: int,
 *   goals: array{revenue_next: float, units_next: int},
 *   next_month_label: string
 * }
 */
function admin_fetch_dashboard_analytics(PDO $pdo): array
{
    $pct = static function (float $num, float $den): float {
        if ($den <= 0.0) {
            return 0.0;
        }

        return round(100.0 * $num / $den, 1);
    };

    $ordersToday = (int) $pdo->query(
        'SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()'
    )->fetchColumn();
    $revenueToday = (float) $pdo->query(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'cancelled'"
    )->fetchColumn();

    $ordersYesterday = (int) $pdo->query(
        'SELECT COUNT(*) FROM orders WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)'
    )->fetchColumn();
    $revenueYesterday = (float) $pdo->query(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND status != 'cancelled'"
    )->fetchColumn();

    $ordersThisMonth = (int) $pdo->query(
        'SELECT COUNT(*) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())'
    )->fetchColumn();
    $revenueThisMonth = (float) $pdo->query(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) AND status != 'cancelled'"
    )->fetchColumn();
    $unitsThisMonth = (int) $pdo->query(
        "SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         WHERE o.status != 'cancelled'
         AND YEAR(o.created_at) = YEAR(CURDATE()) AND MONTH(o.created_at) = MONTH(CURDATE())"
    )->fetchColumn();

    $nonCancelledThisMonth = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) AND status != 'cancelled'"
    )->fetchColumn();
    $avgOrderThisMonth = $nonCancelledThisMonth > 0 ? round($revenueThisMonth / $nonCancelledThisMonth, 2) : 0.0;

    $customersThisMonth = (int) $pdo->query(
        'SELECT COUNT(DISTINCT email) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())'
    )->fetchColumn();

    $thisMonthLabel = date('F Y');

    $ordersAll = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $cancelledAll = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn();

    $cancelledThisMonth = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders WHERE status = 'cancelled' AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())"
    )->fetchColumn();

    $avgCancelledVal = (float) $pdo->query(
        "SELECT COALESCE(AVG(total), 0) FROM orders WHERE status = 'cancelled'"
    )->fetchColumn();

    $monthlyRates = [];
    $stmtMonths = $pdo->query(
        "SELECT
            YEAR(created_at) AS y,
            MONTH(created_at) AS m,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_cnt,
            COUNT(*) AS order_cnt
         FROM orders
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
         GROUP BY YEAR(created_at), MONTH(created_at)
         ORDER BY y ASC, m ASC"
    );
    foreach ($stmtMonths->fetchAll() as $r) {
        $oc = (float) $r['order_cnt'];
        if ($oc > 0.0) {
            $monthlyRates[] = 100.0 * (float) $r['cancelled_cnt'] / $oc;
        }
    }
    $avg6 = $monthlyRates !== [] ? round(array_sum($monthlyRates) / count($monthlyRates), 1) : 0.0;

    $pipeline = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders WHERE status IN ('pending','processing','packed','shipped','out_for_delivery')"
    )->fetchColumn();

    $revGoalStr = admin_get_setting($pdo, 'revenue_goal_next_month', '0');
    $unitsGoalStr = admin_get_setting($pdo, 'units_goal_next_month', '0');
    $revGoal = filter_var($revGoalStr, FILTER_VALIDATE_FLOAT);
    $unitsGoal = filter_var($unitsGoalStr, FILTER_VALIDATE_INT);

    $nextMonth = new DateTimeImmutable('first day of next month');

    return [
        'today' => ['orders' => $ordersToday, 'revenue' => $revenueToday],
        'yesterday' => ['orders' => $ordersYesterday, 'revenue' => $revenueYesterday],
        'this_month' => [
            'orders' => $ordersThisMonth,
            'revenue' => $revenueThisMonth,
            'units_sold' => $unitsThisMonth,
            'avg_order_value' => $avgOrderThisMonth,
            'customers' => $customersThisMonth,
        ],
        'this_month_label' => $thisMonthLabel,
        'cancellation' => [
            'all_time' => [
                'cancelled' => $cancelledAll,
                'orders' => $ordersAll,
                'rate_pct' => $pct((float) $cancelledAll, (float) $ordersAll),
            ],
            'this_month' => [
                'cancelled' => $cancelledThisMonth,
                'orders' => $ordersThisMonth,
                'rate_pct' => $pct((float) $cancelledThisMonth, (float) $ordersThisMonth),
            ],
            'avg_rate_last_6_months_pct' => $avg6,
            'avg_cancelled_order_value' => round($avgCancelledVal, 2),
        ],
        'pipeline' => $pipeline,
        'goals' => [
            'revenue_next' => $revGoal !== false ? (float) $revGoal : 0.0,
            'units_next' => $unitsGoal !== false ? (int) $unitsGoal : 0,
        ],
        'next_month_label' => $nextMonth->format('F Y'),
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function admin_fetch_recent_orders(PDO $pdo, int $limit = 8): array
{
    $limit = max(1, min(50, $limit));
    $sql = "SELECT id, tracking_code, customer_name, total, status, created_at
            FROM orders ORDER BY created_at DESC LIMIT {$limit}";
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

/**
 * @return list<array<string, mixed>>
 */
function admin_fetch_all_orders(PDO $pdo, int $limit = 200): array
{
    $limit = max(1, min(500, $limit));
    $sql = "SELECT id, tracking_code, customer_name, phone, total, payment_method, status, created_at
            FROM orders ORDER BY created_at DESC LIMIT {$limit}";
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

/**
 * @return array<string, mixed>|null
 */
function admin_fetch_order_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, tracking_code, customer_name, email, phone, address, total, payment_method, status, created_at
         FROM orders WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * @return list<array<string, mixed>>
 */
function admin_fetch_order_items(PDO $pdo, int $orderId): array
{
    $sql = 'SELECT oi.qty, oi.unit_price, p.id AS product_id, p.name
            FROM order_items oi
            INNER JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = :oid
            ORDER BY oi.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['oid' => $orderId]);

    return $stmt->fetchAll();
}

/** @var list<string> */
function admin_allowed_order_statuses(): array
{
    return ['pending', 'processing', 'packed', 'shipped', 'out_for_delivery', 'delivered', 'cancelled'];
}

/**
 * All products for inventory admin (includes hidden / out-of-stock).
 *
 * @return list<array<string, mixed>>
 */
function admin_fetch_products_inventory(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT id, name, description, price, image, stock_qty, is_active, created_at
         FROM products ORDER BY id DESC'
    );

    return $stmt->fetchAll();
}

/**
 * @return array<string, mixed>|null
 */
function admin_fetch_product_by_id_admin(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id, name, description, price, image, stock_qty, is_active, created_at
         FROM products WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function admin_count_order_items_for_product(PDO $pdo, int $productId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :pid');
    $stmt->execute(['pid' => $productId]);

    return (int) $stmt->fetchColumn();
}

/**
 * Gallery paths per product (ordered). Keys are product IDs.
 *
 * @param list<int> $productIds
 * @return array<int, list<string>>
 */
function fetch_product_images_bulk(PDO $pdo, array $productIds): array
{
    $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn (int $id): bool => $id > 0)));
    if ($productIds === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $sql = "SELECT product_id, path FROM product_images WHERE product_id IN ($placeholders) ORDER BY product_id ASC, sort_order ASC, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($productIds);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $pid = (int) $row['product_id'];
        $map[$pid][] = (string) $row['path'];
    }

    return $map;
}

/**
 * @return list<array{id: int, path: string, sort_order: int}>
 */
function fetch_product_images_rows(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, path, sort_order FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute(['pid' => $productId]);

    return $stmt->fetchAll();
}

function product_sync_cover_from_gallery(PDO $pdo, int $productId): void
{
    $stmt = $pdo->prepare(
        'SELECT path FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC LIMIT 1'
    );
    $stmt->execute(['pid' => $productId]);
    $path = $stmt->fetchColumn();
    if ($path !== false && (string) $path !== '') {
        $u = $pdo->prepare('UPDATE products SET image = :img WHERE id = :id');
        $u->execute(['img' => (string) $path, 'id' => $productId]);
    }
}

function product_renumber_image_sort_orders(PDO $pdo, int $productId): void
{
    $stmt = $pdo->prepare(
        'SELECT id FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute(['pid' => $productId]);
    /** @var list<int|string> $ids */
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $upd = $pdo->prepare('UPDATE product_images SET sort_order = :so WHERE id = :id');
    foreach ($ids as $i => $id) {
        $upd->execute(['so' => $i, 'id' => (int) $id]);
    }
    product_sync_cover_from_gallery($pdo, $productId);
}

/**
 * Paths to unlink when deleting a product (uploads only; caller uses product_unlink_if_uploaded).
 *
 * @return list<string>
 */
function product_collect_all_image_paths(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare('SELECT path FROM product_images WHERE product_id = :pid');
    $stmt->execute(['pid' => $productId]);
    $fromGallery = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stmt2 = $pdo->prepare('SELECT image FROM products WHERE id = :id');
    $stmt2->execute(['id' => $productId]);
    $cover = $stmt2->fetchColumn();
    $all = [];
    if (is_array($fromGallery)) {
        foreach ($fromGallery as $p) {
            $all[] = (string) $p;
        }
    }
    if ($cover !== false && (string) $cover !== '') {
        $all[] = (string) $cover;
    }

    return array_values(array_unique($all));
}

/** @return list<string> */
function admin_protected_category_slugs(): array
{
    return ['trending', 'best-selling', 'retro', 'jerseys-in-stock'];
}

/**
 * @return list<array<string, mixed>>
 */
function admin_fetch_all_categories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, slug, name, description, banner_image, sort_order FROM categories ORDER BY sort_order ASC, id ASC');

    return $stmt->fetchAll();
}

/**
 * @return array<string, mixed>|null
 */
function admin_fetch_category_by_id(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id, slug, name, description, banner_image, sort_order FROM categories WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function admin_insert_category(
    PDO $pdo,
    string $slug,
    string $name,
    ?string $description,
    string $bannerImage,
    int $sortOrder
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO categories (slug, name, description, banner_image, sort_order) VALUES (:s,:n,:d,:b,:so)'
    );
    $stmt->execute([
        's' => $slug,
        'n' => $name,
        'd' => $description,
        'b' => $bannerImage,
        'so' => $sortOrder,
    ]);
}

function admin_update_category(
    PDO $pdo,
    int $id,
    string $name,
    ?string $description,
    string $bannerImage,
    int $sortOrder
): void {
    $stmt = $pdo->prepare(
        'UPDATE categories SET name=:n, description=:d, banner_image=:b, sort_order=:so WHERE id=:id'
    );
    $stmt->execute([
        'n' => $name,
        'd' => $description,
        'b' => $bannerImage,
        'so' => $sortOrder,
        'id' => $id,
    ]);
}

function admin_delete_category_by_id(PDO $pdo, int $id): bool
{
    $row = admin_fetch_category_by_id($pdo, $id);
    if ($row === null) {
        return false;
    }
    if (in_array((string) $row['slug'], admin_protected_category_slugs(), true)) {
        return false;
    }
    $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);

    return true;
}
