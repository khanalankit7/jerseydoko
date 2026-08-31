<?php

declare(strict_types=1);

header('Content-Type: text/plain; charset=UTF-8');

echo "Jersey store self-check\n";
echo 'This file path: ' . __FILE__ . "\n";
echo 'Store root: ' . __DIR__ . "\n\n";

echo "Open the shop at: index.php (not index.html only — index.html now redirects.)\n\n";

echo 'index.php exists: ' . (file_exists(__DIR__ . '/index.php') ? 'yes' : 'no') . "\n";
echo 'assets/css/styles.css exists: ' . (file_exists(__DIR__ . '/assets/css/styles.css') ? 'yes' : 'no') . "\n\n";

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';

try {
    $n = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    echo "Database OK. Active product rows: {$n}\n";
    $t = fetch_trending_products_by_orders($pdo, 3);
    echo 'Trending query OK (sample ' . count($t) . " rows).\n";
} catch (Throwable $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}

echo "\nIf the site in the browser still looks old:\n";
echo "- Copy this whole folder over your XAMPP htdocs copy again.\n";
echo "- Hard refresh: Ctrl+F5 (Windows) or clear cache.\n";
echo "- Admin: /admin/login.php\n";
