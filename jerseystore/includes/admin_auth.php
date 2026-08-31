<?php

declare(strict_types=1);

require_once __DIR__ . '/queries.php';

function admin_verify_login_password(PDO $pdo, string $plain): bool
{
    $hash = admin_get_setting($pdo, 'admin_password_hash', '');
    if ($hash !== '' && (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$argon'))) {
        return password_verify($plain, $hash);
    }

    $credentials = require dirname(__DIR__) . '/config/admin.php';

    $legacy = (string) ($credentials['password'] ?? '');

    return $legacy !== '' && hash_equals($legacy, $plain);
}

function admin_password_change(PDO $pdo, string $currentPlain, string $newPlain): string
{
    $newPlain = trim($newPlain);
    if (strlen($newPlain) < 8) {
        return 'New password must be at least 8 characters.';
    }
    if (strlen($newPlain) > 200) {
        return 'New password is too long.';
    }
    if (!admin_verify_login_password($pdo, $currentPlain)) {
        return 'Current password is incorrect.';
    }

    $hash = password_hash($newPlain, PASSWORD_DEFAULT);
    if ($hash === false) {
        return 'Could not save password. Try again.';
    }
    admin_set_setting($pdo, 'admin_password_hash', $hash);

    return '';
}
