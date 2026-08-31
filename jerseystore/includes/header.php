<?php



declare(strict_types=1);



$pageTitle = $pageTitle ?? 'Jersey Doko';

$nav_categories = $nav_categories ?? [];

$cartCount = function_exists('cart_count_items') ? cart_count_items() : 0;

$fab_script = basename($_SERVER['SCRIPT_NAME'] ?? '');

/* Floating cart on mobile for every page except checkout (cart page included). */

$show_floating_cart = $fab_script !== 'checkout.php';

$jersey_store_root = dirname(__DIR__);
$jersey_css_v = (string) (@filemtime($jersey_store_root . '/assets/css/styles.css') ?: '1');

$jersey_nav_logo = 'jerseydoko.jpg';
if (isset($pdo) && $pdo instanceof PDO) {
    require_once $jersey_store_root . '/includes/storefront_settings.php';
    $jersey_nav_logo = storefront_fetch_branding($pdo)['nav_logo'];
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

  <meta charset="UTF-8" />

  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <title><?= htmlspecialchars((string) $pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="assets/css/styles.css?v=<?= rawurlencode($jersey_css_v) ?>" />

</head>

<body<?= $show_floating_cart ? ' class="has-mobile-fab"' : '' ?>>

  <nav>

    <a href="index.php" class="site-logo-link logo" aria-label="Jersey Doko home">

      <div class="logo">

        <img src="<?= htmlspecialchars($jersey_nav_logo, ENT_QUOTES, 'UTF-8') ?>" alt="Jersey Doko Logo" />

      </div>

    </a>

    <div class="nav-links" role="navigation" aria-label="Primary Navigation">

      <a href="track-order.php">Track order</a>

      <a href="cart.php" class="nav-cart-featured" aria-label="Shopping cart">

        <svg class="nav-cart-featured__svg" width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">

          <path d="M6 6h15l-1.5 9h-12L6 6zm0 0L5 3H2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>

          <circle cx="9" cy="20" r="1.5" fill="currentColor"/>

          <circle cx="18" cy="20" r="1.5" fill="currentColor"/>

        </svg>

        <span class="nav-cart-featured__text">Cart</span>

        <?php if ($cartCount > 0) { ?>

        <span class="cart-count-badge nav-cart-featured__badge"><?= (int) $cartCount ?></span>

        <?php } ?>

      </a>

      <?php if (!empty($nav_categories)) { ?>

        <?php foreach ($nav_categories as $nc) {

            if (($nc['slug'] ?? '') === 'best-selling') {

                continue;

            }

            ?>

          <a href="index.php#<?= htmlspecialchars((string) $nc['slug'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $nc['name'], ENT_QUOTES, 'UTF-8') ?></a>

        <?php } ?>

      <?php } else { ?>

        <a href="index.php#trending">Trending</a>

        <a href="index.php#retro">Retro Kits</a>

        <a href="index.php#jerseys-in-stock">In Stock</a>

      <?php } ?>

    </div>

  </nav>

