<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_goals'])) {
    $revRaw = trim((string) ($_POST['revenue_goal_next'] ?? ''));
    $unitsRaw = trim((string) ($_POST['units_goal_next'] ?? ''));
    $rev = filter_var($revRaw, FILTER_VALIDATE_FLOAT);
    $units = filter_var($unitsRaw, FILTER_VALIDATE_INT);
    if ($rev === false || $rev < 0 || $rev > 999999999.99) {
        $_SESSION['admin_flash_error'] = 'Enter a valid revenue goal (Rs., zero or more).';
        header('Location: dashboard.php');
        exit;
    }
    if ($units === false || $units < 0 || $units > 2147483647) {
        $_SESSION['admin_flash_error'] = 'Enter a valid units goal (whole number, zero or more).';
        header('Location: dashboard.php');
        exit;
    }
    try {
        admin_set_setting($pdo, 'revenue_goal_next_month', (string) round($rev, 2));
        admin_set_setting($pdo, 'units_goal_next_month', (string) $units);
        $_SESSION['admin_flash'] = 'Next month targets saved.';
        unset($_SESSION['admin_flash_error']);
    } catch (Throwable $e) {
        $_SESSION['admin_flash_error'] = 'Could not save goals. Import database/migration_admin_dashboard.sql if the admin_settings table is missing.';
    }
    header('Location: dashboard.php');
    exit;
}

$stats = admin_fetch_dashboard_stats($pdo);

try {
    $a = admin_fetch_dashboard_analytics($pdo);
    $analyticsError = null;
} catch (Throwable $e) {
    $a = null;
    $analyticsError = 'Analytics require the latest database update. Import database/migration_admin_dashboard.sql in phpMyAdmin.';
}

$recent = admin_fetch_recent_orders($pdo, 8);

$flash = $_SESSION['admin_flash'] ?? '';
$flashErr = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash'], $_SESSION['admin_flash_error']);

admin_layout_start('Dashboard', 'dashboard', 'Overview');
?>

      <?php if ($flashErr !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flashErr, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <?php if ($analyticsError !== null) { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($analyticsError, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <?php if ($a !== null) { ?>
      <h2 class="admin-dash-section-title">Today</h2>
      <div class="admin-kpi-grid">
        <div class="admin-kpi">
          <div class="admin-kpi__label">Orders today</div>
          <div class="admin-kpi__value admin-kpi__value--accent"><?= number_format($a['today']['orders']) ?></div>
          <div class="admin-kpi__hint">All orders placed today</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Revenue today</div>
          <div class="admin-kpi__value"><?= htmlspecialchars(format_npr($a['today']['revenue']), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="admin-kpi__hint">Excludes cancelled orders</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Yesterday</div>
          <div class="admin-kpi__value"><?= number_format($a['yesterday']['orders']) ?> orders</div>
          <div class="admin-kpi__hint"><?= htmlspecialchars(format_npr($a['yesterday']['revenue']), ENT_QUOTES, 'UTF-8') ?> revenue</div>
        </div>
      </div>

      <h2 class="admin-dash-section-title"><?= htmlspecialchars($a['this_month_label'], ENT_QUOTES, 'UTF-8') ?> — this month</h2>
      <div class="admin-kpi-grid">
        <div class="admin-kpi">
          <div class="admin-kpi__label">Orders</div>
          <div class="admin-kpi__value admin-kpi__value--accent"><?= number_format($a['this_month']['orders']) ?></div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Revenue</div>
          <div class="admin-kpi__value"><?= htmlspecialchars(format_npr($a['this_month']['revenue']), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="admin-kpi__hint">Non-cancelled orders</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Jerseys sold</div>
          <div class="admin-kpi__value"><?= number_format($a['this_month']['units_sold']) ?></div>
          <div class="admin-kpi__hint">Total jersey units on non-cancelled orders</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Avg order value</div>
          <div class="admin-kpi__value"><?= htmlspecialchars(format_npr($a['this_month']['avg_order_value']), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="admin-kpi__hint">This month, non-cancelled</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Unique customers</div>
          <div class="admin-kpi__value"><?= number_format($a['this_month']['customers']) ?></div>
          <div class="admin-kpi__hint">Distinct emails ordering this month</div>
        </div>
      </div>

      <h2 class="admin-dash-section-title">Cancellation</h2>
      <div class="admin-kpi-grid">
        <div class="admin-kpi">
          <div class="admin-kpi__label">Cancelled (all time)</div>
          <div class="admin-kpi__value"><?= number_format($a['cancellation']['all_time']['cancelled']) ?></div>
          <div class="admin-kpi__hint">of <?= number_format($a['cancellation']['all_time']['orders']) ?> total orders</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Cancellation rate</div>
          <div class="admin-kpi__value admin-kpi__value--accent"><?= htmlspecialchars((string) $a['cancellation']['all_time']['rate_pct'], ENT_QUOTES, 'UTF-8') ?>%</div>
          <div class="admin-kpi__hint">All-time share of cancelled orders</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">This month rate</div>
          <div class="admin-kpi__value"><?= htmlspecialchars((string) $a['cancellation']['this_month']['rate_pct'], ENT_QUOTES, 'UTF-8') ?>%</div>
          <div class="admin-kpi__hint"><?= number_format($a['cancellation']['this_month']['cancelled']) ?> cancelled this month</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">6-month avg rate</div>
          <div class="admin-kpi__value"><?= htmlspecialchars((string) $a['cancellation']['avg_rate_last_6_months_pct'], ENT_QUOTES, 'UTF-8') ?>%</div>
          <div class="admin-kpi__hint">Average of monthly cancellation % (rolling)</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Avg cancelled order</div>
          <div class="admin-kpi__value"><?= htmlspecialchars(format_npr($a['cancellation']['avg_cancelled_order_value']), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="admin-kpi__hint">Mean order total when status is cancelled</div>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Targets — <?= htmlspecialchars($a['next_month_label'], ENT_QUOTES, 'UTF-8') ?></h2>
        </div>
        <div class="admin-panel__body" style="padding: 20px;">
          <p style="margin: 0 0 16px; color: var(--admin-muted); font-size: 14px; line-height: 1.5; max-width: 720px;">
            Set revenue and jersey-unit goals for the <strong style="color: var(--admin-text);">upcoming calendar month</strong>.
            Use “this month” cards above to compare how you are tracking before the month turns over.
          </p>
          <form method="post" action="dashboard.php" class="admin-goals-form">
            <input type="hidden" name="save_goals" value="1" />
            <div class="admin-form-row admin-form-row--split">
              <div>
                <label for="goal-rev">Revenue goal (Rs.)</label>
                <input id="goal-rev" name="revenue_goal_next" type="text" class="admin-input" inputmode="decimal" value="<?= htmlspecialchars((string) $a['goals']['revenue_next'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div>
                <label for="goal-units">Jerseys sold goal (units)</label>
                <input id="goal-units" name="units_goal_next" type="number" class="admin-input" min="0" max="2147483647" step="1" value="<?= (int) $a['goals']['units_next'] ?>" />
              </div>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Save targets</button>
          </form>
        </div>
      </div>

      <h2 class="admin-dash-section-title">Fulfillment</h2>
      <div class="admin-kpi-grid admin-kpi-grid--tight">
        <div class="admin-kpi">
          <div class="admin-kpi__label">Orders in pipeline</div>
          <div class="admin-kpi__value"><?= number_format($a['pipeline']) ?></div>
          <div class="admin-kpi__hint">Pending through out for delivery</div>
        </div>
      </div>
      <?php } ?>

      <h2 class="admin-dash-section-title">All-time snapshot</h2>
      <div class="admin-kpi-grid">
        <div class="admin-kpi">
          <div class="admin-kpi__label">Total orders</div>
          <div class="admin-kpi__value admin-kpi__value--accent"><?= number_format($stats['orders_total']) ?></div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Revenue (all time)</div>
          <div class="admin-kpi__value"><?= htmlspecialchars(format_npr($stats['revenue']), ENT_QUOTES, 'UTF-8') ?></div>
          <div class="admin-kpi__hint">Excludes cancelled orders</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Pending orders</div>
          <div class="admin-kpi__value"><?= number_format($stats['pending']) ?></div>
          <div class="admin-kpi__hint">Needs processing or shipping update</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Low stock (≤5)</div>
          <div class="admin-kpi__value"><?= number_format($stats['low_stock']) ?></div>
          <div class="admin-kpi__hint">Active products with 1–5 units</div>
        </div>
        <div class="admin-kpi">
          <div class="admin-kpi__label">Active products</div>
          <div class="admin-kpi__value"><?= number_format($stats['products_active']) ?></div>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Recent orders</h2>
          <a class="admin-panel__action" href="orders.php">View all orders</a>
        </div>
        <div class="admin-panel__body">
          <?php if ($recent === []) { ?>
            <p class="admin-empty">No orders yet. Customer orders will appear here.</p>
          <?php } else { ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Tracking</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recent as $o) {
                      $st = (string) $o['status'];
                      ?>
                  <tr>
                    <td><a href="order.php?id=<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
                    <td class="admin-mono"><?= htmlspecialchars((string) $o['tracking_code'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $o['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(format_npr((float) $o['total']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="admin-badge <?= admin_status_badge_class($st) ?>"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars(date('M j, Y g:i A', strtotime((string) $o['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          <?php } ?>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Quick actions</h2>
        </div>
        <div class="admin-panel__body" style="padding: 20px; display: flex; flex-wrap: wrap; gap: 12px;">
          <a class="admin-btn admin-btn--primary" href="orders.php">Manage orders</a>
          <a class="admin-btn admin-btn--ghost" href="inventory.php">Manage inventory</a>
          <a class="admin-btn admin-btn--ghost" href="customize.php">Customize storefront</a>
          <a class="admin-btn admin-btn--ghost" href="manage-sections.php">Featured placements</a>
          <a class="admin-btn admin-btn--ghost" href="../index.php" target="_blank" rel="noopener">Open storefront</a>
        </div>
      </div>

<?php
admin_layout_end();
