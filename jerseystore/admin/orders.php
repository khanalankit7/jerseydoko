<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/order_tracking.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$allowed = admin_allowed_order_statuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $oid = (int) ($_POST['order_id'] ?? 0);
    $newStatus = strtolower(trim((string) ($_POST['status'] ?? '')));
    if ($oid > 0 && in_array($newStatus, $allowed, true)) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $oid]);
        $_SESSION['admin_flash_orders'] = 'Order #' . $oid . ' status updated.';
    } else {
        $_SESSION['admin_flash_orders_err'] = 'Could not update that order status.';
    }
    header('Location: orders.php');
    exit;
}

$flash_ok = $_SESSION['admin_flash_orders'] ?? '';
$flash_err = $_SESSION['admin_flash_orders_err'] ?? '';
unset($_SESSION['admin_flash_orders'], $_SESSION['admin_flash_orders_err']);

$orders = admin_fetch_all_orders($pdo, 300);

admin_layout_start('Orders', 'orders', 'Orders');
?>

      <?php if ($flash_err !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flash_err, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash_ok !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash_ok, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <p style="color: var(--admin-muted); margin: 0 0 16px; font-size: 14px;">
        Change status from the list below or open an order for full details. Customers see the same status on <strong style="color: var(--admin-accent);">Track order</strong>.
      </p>

      <?php if ($orders === []) { ?>
        <p class="admin-empty">No orders yet.</p>
      <?php } else { ?>
        <div class="admin-panel">
          <div class="admin-panel__head">
            <h2 class="admin-panel__title">All orders (newest first)</h2>
          </div>
          <div class="admin-panel__body">
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Tracking</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Placed</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($orders as $o) {
                      $oid = (int) $o['id'];
                      $st = strtolower(trim((string) $o['status']));
                      ?>
                  <tr>
                    <td><a href="order.php?id=<?= $oid ?>">#<?= $oid ?></a></td>
                    <td class="admin-mono"><?= htmlspecialchars((string) $o['tracking_code'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $o['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $o['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(format_npr((float) $o['total']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="font-size:13px;"><?= htmlspecialchars(payment_method_label((string) ($o['payment_method'] ?? 'cod')), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                      <form method="post" action="orders.php" class="admin-status-form">
                        <input type="hidden" name="action" value="update_status" />
                        <input type="hidden" name="order_id" value="<?= $oid ?>" />
                        <select name="status" class="admin-select admin-select--compact" aria-label="Status for order <?= $oid ?>">
                          <?php foreach ($allowed as $opt) { ?>
                            <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>"<?= $opt === $st ? ' selected' : '' ?>><?= htmlspecialchars(order_status_label($opt), ENT_QUOTES, 'UTF-8') ?></option>
                          <?php } ?>
                        </select>
                        <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Save</button>
                      </form>
                    </td>
                    <td><?= htmlspecialchars(date('M j, Y g:i A', strtotime((string) $o['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php } ?>

<?php
admin_layout_end();
