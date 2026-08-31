<?php

declare(strict_types=1);

/**
 * Allocate a unique 6-digit tracking code (100000–999999).
 */
function allocate_tracking_code(PDO $pdo): string
{
    for ($i = 0; $i < 100; $i++) {
        $code = (string) random_int(100000, 999999);
        $stmt = $pdo->prepare('SELECT 1 FROM orders WHERE tracking_code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }

    throw new RuntimeException('Could not allocate a unique tracking code.');
}

/**
 * Normalize user input to a 6-digit string or null.
 */
function normalize_tracking_code(string $raw): ?string
{
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    if (strlen($digits) !== 6) {
        return null;
    }

    return $digits;
}

/**
 * Public order row (no sensitive fields) for tracking display.
 *
 * @return array<string, mixed>|null
 */
function fetch_order_by_tracking_code(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, tracking_code, customer_name, email, phone, address, total, payment_method, status, created_at
         FROM orders WHERE tracking_code = :c LIMIT 1'
    );
    $stmt->execute(['c' => $code]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * @return list<array<string, mixed>>
 */
function fetch_order_items_for_tracking(PDO $pdo, int $orderId): array
{
    $sql = 'SELECT oi.qty, oi.unit_price, p.name
            FROM order_items oi
            INNER JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = :oid
            ORDER BY oi.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['oid' => $orderId]);

    return $stmt->fetchAll();
}

function order_status_label(string $status): string
{
    return match (strtolower($status)) {
        'pending' => 'Order received',
        'processing' => 'Processing',
        'packed' => 'Packed',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

/** @return list<string> */
function order_allowed_payment_methods(): array
{
    return ['cod', 'esewa', 'bank_transfer'];
}

function payment_method_label(string $method): string
{
    return match (strtolower($method)) {
        'cod' => 'Cash on delivery',
        'esewa' => 'eSewa',
        'bank_transfer' => 'Bank transfer',
        default => ucfirst(str_replace('_', ' ', $method)),
    };
}

/**
 * Relative image path for checkout QR (site root), or null for COD.
 */
function order_payment_qr_image(string $method): ?string
{
    return match (strtolower($method)) {
        'esewa' => 'esewa.jpg',
        'bank_transfer' => 'bank.jpg',
        default => null,
    };
}
