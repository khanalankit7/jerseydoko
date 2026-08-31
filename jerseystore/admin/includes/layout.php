<?php

declare(strict_types=1);

/**
 * Relative base for admin assets (files in /admin/).
 */
function admin_asset_url(string $path): string
{
    return 'assets/' . ltrim($path, '/');
}

function admin_status_badge_class(string $status): string
{
    return match (strtolower($status)) {
        'pending' => 'admin-badge--pending',
        'processing', 'packed' => 'admin-badge--processing',
        'shipped', 'out_for_delivery' => 'admin-badge--shipped',
        'delivered' => 'admin-badge--delivered',
        'cancelled' => 'admin-badge--cancelled',
        default => 'admin-badge--pending',
    };
}

/**
 * @param 'dashboard'|'orders'|'sections'|'inventory'|'customize'|'home-content'|'store-cats'|'account' $activeNav
 */
function admin_layout_start(string $browserTitle, string $activeNav, string $pageHeading = ''): void
{
    $h = $pageHeading !== '' ? $pageHeading : $browserTitle;
    $cssPath = dirname(__DIR__) . '/assets/admin.css';
    $cssV = (string) (@filemtime($cssPath) ?: '1');
    $css = admin_asset_url('admin.css') . '?v=' . rawurlencode($cssV);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title><?= htmlspecialchars($browserTitle, ENT_QUOTES, 'UTF-8') ?> · Jersey Doko Admin</title>
  <link rel="stylesheet" href="<?= htmlspecialchars($css, ENT_QUOTES, 'UTF-8') ?>" />
</head>
<body class="admin-body">
<div class="admin-app">
  <aside class="admin-sidebar" aria-label="Admin navigation">
    <div class="admin-brand">
      <span class="admin-brand__mark" aria-hidden="true">JD</span>
      <div>
        <span class="admin-brand__text">Jersey Doko</span>
        <span class="admin-brand__sub">Store admin</span>
      </div>
    </div>
    <nav class="admin-nav" aria-label="Main">
      <span class="admin-nav__label">Customize storefront</span>
      <a href="customize.php" class="admin-nav__link<?= $activeNav === 'customize' ? ' is-active' : '' ?>">Overview</a>
      <a href="homepage-content.php" class="admin-nav__link<?= $activeNav === 'home-content' ? ' is-active' : '' ?>">Homepage &amp; media</a>
      <a href="store-categories.php" class="admin-nav__link<?= $activeNav === 'store-cats' ? ' is-active' : '' ?>">Categories &amp; banners</a>
      <a href="manage-sections.php" class="admin-nav__link<?= $activeNav === 'sections' ? ' is-active' : '' ?>">Featured placements</a>

      <span class="admin-nav__label">Operations</span>
      <a href="dashboard.php" class="admin-nav__link<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>">Dashboard</a>
      <a href="orders.php" class="admin-nav__link<?= $activeNav === 'orders' ? ' is-active' : '' ?>">Orders</a>
      <a href="inventory.php" class="admin-nav__link<?= $activeNav === 'inventory' ? ' is-active' : '' ?>">Inventory</a>
    </nav>
    <div class="admin-sidebar__foot">
      <a href="account.php" class="admin-nav__link<?= $activeNav === 'account' ? ' is-active' : '' ?>">Account &amp; password</a>
      <a href="../index.php" class="admin-nav__link admin-nav__link--ghost" target="_blank" rel="noopener noreferrer">View storefront</a>
      <a href="logout.php" class="admin-nav__link admin-nav__link--danger">Log out</a>
    </div>
  </aside>
  <div class="admin-main">
    <header class="admin-topbar">
      <h1 class="admin-topbar__title"><?= htmlspecialchars($h, ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="admin-topbar__meta"><?= date('l, F j, Y') ?></p>
    </header>
    <div class="admin-content">
<?php
}

function admin_layout_end(): void
{
    ?>
    </div>
  </div>
</div>
</body>
</html>
<?php
}

function admin_login_layout_start(string $title): void
{
    $cssPath = dirname(__DIR__) . '/assets/admin.css';
    $cssV = (string) (@filemtime($cssPath) ?: '1');
    $css = admin_asset_url('admin.css') . '?v=' . rawurlencode($cssV);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · Jersey Doko Admin</title>
  <link rel="stylesheet" href="<?= htmlspecialchars($css, ENT_QUOTES, 'UTF-8') ?>" />
</head>
<body class="admin-body">
<?php
}

function admin_login_layout_end(): void
{
    ?>
</body>
</html>
<?php
}
