<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_tracking.php';

$trackParam = normalize_tracking_code((string) ($_GET['track'] ?? ''));
$orderId = (int) ($_GET['id'] ?? 0);
$order = null;
if ($trackParam !== null) {
    $order = fetch_order_by_tracking_code($pdo, $trackParam);
} elseif ($orderId > 0) {
    $stmt = $pdo->prepare('SELECT id, tracking_code, customer_name, email, phone, address, total, payment_method, status, created_at FROM orders WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch() ?: null;
}

$pageTitle = 'Order confirmed | Jersey Doko';
$nav_categories = fetch_categories($pdo);

require_once __DIR__ . '/includes/header.php';
?>

  <div class="page-inner">
    <h1>Thank you!</h1>
    <?php if ($order) { ?>
      <p style="color:#ccc;margin-bottom:16px;">Your order has been received. Save your tracking number below.</p>
      <div class="tracking-code-box" role="status" aria-live="polite">
        <div class="tracking-code-label">Your 6-digit tracking number</div>
        <div class="tracking-code-digits"><?= htmlspecialchars((string) ($order['tracking_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
      </div>
      <p style="color:#ccc;margin:16px 0 8px;">
        Status: <strong style="color:#00ffae;"><?= htmlspecialchars(order_status_label((string) ($order['status'] ?? 'pending')), ENT_QUOTES, 'UTF-8') ?></strong>
      </p>
      <p style="color:#ccc;margin-bottom:12px;">
        Total: <strong style="color:#00ffae;"><?= htmlspecialchars(format_npr((float) $order['total']), ENT_QUOTES, 'UTF-8') ?></strong>
      </p>
      <p style="color:#888;font-size:0.95rem;margin-bottom:16px;">
        Use this number on the
        <a href="track-order.php?code=<?= rawurlencode((string) ($order['tracking_code'] ?? '')) ?>" style="color:#00ffae;">Track order</a>
        page or in the tracker on your
        <a href="cart.php?code=<?= rawurlencode((string) ($order['tracking_code'] ?? '')) ?>" style="color:#00ffae;">Cart</a>
        page anytime.
      </p>
      <?php
        $payM = strtolower((string) ($order['payment_method'] ?? 'cod'));
        $qrPath = order_payment_qr_image($payM);
        ?>
      <div class="order-success-pay" style="margin:20px 0;padding:16px;border-radius:12px;border:1px solid rgba(0,255,174,0.25);background:rgba(0,0,0,0.25);">
        <p style="color:#ccc;margin:0 0 8px;"><strong style="color:#00ffae;">Payment:</strong> <?= htmlspecialchars(payment_method_label($payM), ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($payM === 'cod') { ?>
          <p style="color:#888;font-size:0.95rem;margin:0;">You will pay in cash when the order is delivered.</p>
        <?php } else { ?>
          <p style="color:#ccc;font-size:0.95rem;margin:0 0 12px;">
            Please complete payment and mention tracking number <strong style="color:#00ffae;font-family:ui-monospace,monospace;"><?= htmlspecialchars((string) ($order['tracking_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong> in the remarks / reference field.
          </p>
          <?php if ($qrPath !== null) { ?>
          <div class="order-success-qr-wrap">
            <img src="<?= htmlspecialchars($qrPath, ENT_QUOTES, 'UTF-8') ?>" alt="Payment QR" class="order-success-qr-img" width="220" height="220" loading="lazy" />
          </div>
          <?php } ?>
        <?php } ?>
      </div>
      <p style="color:#888;font-size:0.95rem;">We will contact you at the phone or email you provided to confirm delivery.</p>
    <?php } else { ?>
      <p style="color:#ccc;">We could not find that order reference. If you need help, contact us on WhatsApp.</p>
    <?php } ?>
    <div style="margin-top:28px;">
      <a class="buy-button" href="index.php" style="display:inline-block;width:auto;text-decoration:none;">Continue shopping</a>
    </div>
  </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
