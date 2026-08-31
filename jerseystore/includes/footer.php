<?php

declare(strict_types=1);

if (!isset($show_floating_cart)) {
    $fab_script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $show_floating_cart = $fab_script !== 'checkout.php';
}
$fab_cart_count = function_exists('cart_count_items') ? cart_count_items() : 0;
$jersey_store_root = dirname(__DIR__);
$jersey_js_v = (string) (@filemtime($jersey_store_root . '/assets/js/main.js') ?: '1');

?>
  <footer>
    &copy; 2026 Jersey Doko &amp; Ankit 512. All rights reserved.
  </footer>
  <?php if ($show_floating_cart) { ?>
  <a href="cart.php" class="fab-mobile-cart" aria-label="Open shopping cart">
    <svg class="fab-mobile-cart__svg" width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M6 6h15l-1.5 9h-12L6 6zm0 0L5 3H2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      <circle cx="9" cy="20" r="1.5" fill="currentColor"/>
      <circle cx="18" cy="20" r="1.5" fill="currentColor"/>
    </svg>
    <?php if ($fab_cart_count > 0) { ?>
    <span class="fab-mobile-cart__badge"><?= (int) $fab_cart_count ?></span>
    <?php } ?>
  </a>
  <?php } ?>
  <script src="assets/js/main.js?v=<?= rawurlencode($jersey_js_v) ?>" defer></script>
</body>
</html>
