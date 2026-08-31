<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_tracking.php';

$rawCode = (string) ($_GET['code'] ?? $_POST['code'] ?? '');
$code = normalize_tracking_code($rawCode);
$order = $code ? fetch_order_by_tracking_code($pdo, $code) : null;
$items = $order ? fetch_order_items_for_tracking($pdo, (int) $order['id']) : [];

$pageTitle = 'Track order | Jersey Doko';
$nav_categories = fetch_categories($pdo);

require_once __DIR__ . '/includes/header.php';
?>

  <div class="page-inner track-page">
    <h1>Track your order</h1>
    <p class="track-lead">Enter the <strong>6-digit tracking number</strong> shown on your order confirmation.</p>

    <form class="track-form" method="get" action="track-order.php">
      <label for="track-code">Tracking number</label>
      <div class="track-form-row">
        <input
          id="track-code"
          name="code"
          type="text"
          inputmode="numeric"
          pattern="[0-9]{6}"
          maxlength="6"
          autocomplete="one-time-code"
          placeholder="000000"
          value="<?= htmlspecialchars($rawCode, ENT_QUOTES, 'UTF-8') ?>"
        />
        <button type="submit" class="buy-button track-submit">Track</button>
      </div>
    </form>

    <?php if ($rawCode !== '' && $code === null) { ?>
      <div class="flash flash-error">Please enter exactly 6 digits.</div>
    <?php } elseif ($code !== null && $order === null) { ?>
      <div class="flash flash-error">No order found with that tracking number. Check the digits and try again.</div>
    <?php } elseif ($order !== null) { ?>
      <div class="track-result track-result--wide">
        <?php
        $summary_order = $order;
        $summary_items = $items;
        require __DIR__ . '/includes/track_order_summary.php';
        ?>
      </div>
    <?php } ?>
  </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
