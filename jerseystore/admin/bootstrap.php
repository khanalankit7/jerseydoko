<?php

declare(strict_types=1);

const JERSEY_STORE = true;

$admin_root = dirname(__DIR__);
require_once $admin_root . '/includes/init.php';

$credentials = require $admin_root . '/config/admin.php';
/** @var string Plain-text admin password from config (used on login page only). */
$admin_password = (string) ($credentials['password'] ?? '');

function admin_require_login(): void
{
    if (empty($_SESSION['jersey_admin'])) {
        header('Location: login.php');
        exit;
    }
}
