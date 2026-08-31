<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/order_tracking.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$id = (int) ($_GET['id'] ?? 0);
$allowed = admin_allowed_order_statuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $id = (int) ($_POST['order_id'] ?? $_GET['id'] ?? 0);
    $newStatus = strtolower(trim((string) $_POST['status']));
    if ($id > 0 && in_array($newStatus, $allowed, true)) {
        $u = $pdo->prepare('UPDATE orders SET status = :s WHERE id = :id');
        $u->execute(['s' => $newStatus, 'id' => $id]);
        header('Location: order.php?id=' . $id . '&saved=1');
        exit;
    }
}

if ($id <= 0) {
    header('Location: orders.php');
    exit;
}

$order = admin_fetch_order_by_id($pdo, $id);
if ($order === null) {
    header('Location: orders.php');
    exit;
}

$items = admin_fetch_order_items($pdo, $id);
$saved = isset($_GET['saved']);
$st = strtolower(trim((string) $order['status']));

admin_layout_start('Order #' . $id, 'orders', 'Order #' . $id);
?>

      <?php if ($saved) { ?>
        <div class="admin-flash admin-flash--ok">Order status updated.</div>
      <?php } ?>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Fulfillment</h2>
          <form method="post" action="order.php?id=<?= $id ?>" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <input type="hidden" name="order_id" value="<?= $id ?>" />
            <label for="order-status" class="visually-hidden">Status</label>
            <select id="order-status" name="status" class="admin-select" style="max-width: 220px;">
              <?php foreach ($allowed as $opt) { ?>
                <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>"<?= $opt === $st ? ' selected' : '' ?>><?= htmlspecialchars(order_status_label($opt), ENT_QUOTES, 'UTF-8') ?></option>
              <?php } ?>
            </select>
            <button type="submit" class="admin-btn admin-btn--primary">Update status</button>
          </form>
        </div>
        <div class="admin-panel__body">
          <p style="margin: 0 20px 16px; font-size: 14px;">
            Current: <span class="admin-badge <?= admin_status_badge_class($st) ?>"><?= htmlspecialchars((string) $order['status'], ENT_QUOTES, 'UTF-8') ?></span>
            · <?= htmlspecialchars(order_status_label($st), ENT_QUOTES, 'UTF-8') ?>
          </p>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Customer &amp; delivery</h2>
          <a class="admin-panel__action" href="orders.php">← Back to orders</a>
        </div>
        <dl class="admin-dl">
          <div class="admin-dl__row">
            <dt>Tracking #</dt>
            <dd class="admin-mono"><?= htmlspecialchars((string) $order['tracking_code'], ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Name</dt>
            <dd><?= htmlspecialchars((string) $order['customer_name'], ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Email</dt>
            <dd><a href="mailto:<?= htmlspecialchars((string) $order['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $order['email'], ENT_QUOTES, 'UTF-8') ?></a></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Phone</dt>
            <dd><a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $order['phone']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $order['phone'], ENT_QUOTES, 'UTF-8') ?></a></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Address</dt>
            <dd><?= nl2br(htmlspecialchars((string) $order['address'], ENT_QUOTES, 'UTF-8')) ?></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Placed</dt>
            <dd><?= htmlspecialchars(date('M j, Y g:i A', strtotime((string) $order['created_at'])), ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Order total</dt>
            <dd><strong><?= htmlspecialchars(format_npr((float) $order['total']), ENT_QUOTES, 'UTF-8') ?></strong></dd>
          </div>
          <div class="admin-dl__row">
            <dt>Payment</dt>
            <dd><?= htmlspecialchars(payment_method_label((string) ($order['payment_method'] ?? 'cod')), ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
        </dl>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Line items</h2>
        </div>
        <ul class="admin-order-items">
          <?php foreach ($items as $it) {
              $line = (int) $it['qty'] * (float) $it['unit_price'];
              ?>
          <li>
            <span><?= htmlspecialchars((string) $it['name'], ENT_QUOTES, 'UTF-8') ?> × <?= (int) $it['qty'] ?></span>
            <span><?= htmlspecialchars(format_npr($line), ENT_QUOTES, 'UTF-8') ?></span>
          </li>
          <?php } ?>
        </ul>
      </div>

<?php
admin_layout_end();
