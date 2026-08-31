<?php

declare(strict_types=1);

/** @var array<string, mixed> $summary_order */
/** @var list<array<string, mixed>> $summary_items */

$name = (string) ($summary_order['customer_name'] ?? '');
$phone = (string) ($summary_order['phone'] ?? '');
$address = (string) ($summary_order['address'] ?? '');
$status = (string) ($summary_order['status'] ?? '');
$code = (string) ($summary_order['tracking_code'] ?? '');
$total = (float) ($summary_order['total'] ?? 0);
$payMethod = strtolower((string) ($summary_order['payment_method'] ?? 'cod'));
$payQr = order_payment_qr_image($payMethod);
$created = (string) ($summary_order['created_at'] ?? '');
$ts = strtotime($created);
$dateLabel = $ts !== false ? date('M j, Y g:i A', $ts) : $created;

?>
<div class="track-summary">
  <div class="track-summary-code"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></div>
  <dl class="track-summary-dl">
    <div class="track-summary-row">
      <dt>Name</dt>
      <dd><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></dd>
    </div>
    <div class="track-summary-row">
      <dt>Phone</dt>
      <dd>
        <?php if ($phone !== '') { ?>
          <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $phone), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?></a>
        <?php } else { ?>
          —
        <?php } ?>
      </dd>
    </div>
    <div class="track-summary-row track-summary-row--block">
      <dt>Address</dt>
      <dd><?= nl2br(htmlspecialchars($address, ENT_QUOTES, 'UTF-8')) ?></dd>
    </div>
    <div class="track-summary-row">
      <dt>Status</dt>
      <dd><strong class="track-status-pill"><?= htmlspecialchars(order_status_label($status), ENT_QUOTES, 'UTF-8') ?></strong></dd>
    </div>
    <div class="track-summary-row">
      <dt>Ordered</dt>
      <dd><?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?></dd>
    </div>
    <div class="track-summary-row">
      <dt>Total</dt>
      <dd><strong style="color:#00ffae;"><?= htmlspecialchars(format_npr($total), ENT_QUOTES, 'UTF-8') ?></strong></dd>
    </div>
    <div class="track-summary-row track-summary-row--block">
      <dt>Payment</dt>
      <dd>
        <?= htmlspecialchars(payment_method_label($payMethod), ENT_QUOTES, 'UTF-8') ?>
        <?php if ($payQr !== null) { ?>
        <img src="<?= htmlspecialchars($payQr, ENT_QUOTES, 'UTF-8') ?>" alt="" class="track-pay-qr" width="140" height="140" loading="lazy" />
        <?php } ?>
      </dd>
    </div>
  </dl>

  <?php if ($summary_items !== []) { ?>
  <h3 class="track-items-title">Items</h3>
  <ul class="track-items">
    <?php foreach ($summary_items as $it) {
        $line = (int) $it['qty'] * (float) $it['unit_price'];
        ?>
    <li>
      <span><?= htmlspecialchars((string) $it['name'], ENT_QUOTES, 'UTF-8') ?> × <?= (int) $it['qty'] ?></span>
      <span><?= htmlspecialchars(format_npr($line), ENT_QUOTES, 'UTF-8') ?></span>
    </li>
    <?php } ?>
  </ul>
  <?php } ?>
</div>
