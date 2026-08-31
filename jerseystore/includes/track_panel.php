<?php

declare(strict_types=1);

$panel_code = isset($panel_prefill_code) ? (string) $panel_prefill_code : '';
$panel_order = $track_panel_order ?? null;
$panel_items = $track_panel_items ?? [];
$panel_err = $track_panel_error ?? null;

?>
<aside class="track-side-panel" aria-labelledby="track-side-heading">
  <h2 id="track-side-heading">Track your order</h2>
  <p class="track-side-text">Enter the <strong>6-digit</strong> code from your confirmation. You can track here anytime, with or without items in your cart.</p>

  <form class="track-side-form" method="get" action="cart.php">
    <label class="visually-hidden" for="side-track-code">6-digit tracking number</label>
    <input
      id="side-track-code"
      name="code"
      type="text"
      inputmode="numeric"
      pattern="[0-9]*"
      maxlength="6"
      placeholder="000000"
      autocomplete="one-time-code"
      value="<?= htmlspecialchars($panel_code, ENT_QUOTES, 'UTF-8') ?>"
    />
    <button type="submit" class="buy-button track-side-submit">Track order</button>
  </form>

  <?php if ($panel_err === 'format') { ?>
    <div class="flash flash-error track-side-flash">Please enter exactly 6 digits.</div>
  <?php } elseif ($panel_err === 'notfound') { ?>
    <div class="flash flash-error track-side-flash">No order found with that number.</div>
  <?php } elseif (is_array($panel_order)) { ?>
    <?php
    $summary_order = $panel_order;
    $summary_items = is_array($panel_items) ? $panel_items : [];
    require __DIR__ . '/track_order_summary.php';
    ?>
  <?php } ?>

  <a class="track-side-link" href="track-order.php<?= $panel_code !== '' && strlen($panel_code) === 6 ? '?code=' . rawurlencode($panel_code) : '' ?>">Open full tracking page</a>
</aside>
