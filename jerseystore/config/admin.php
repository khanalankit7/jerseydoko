<?php

declare(strict_types=1);

/**
 * Admin UI password (change after first login).
 * Override with env JERSEY_ADMIN_PASS for production.
 */
return [
    'password' => getenv('JERSEY_ADMIN_PASS') ?: 'admin123',
];
