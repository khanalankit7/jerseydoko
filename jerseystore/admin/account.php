<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$err = '';
$ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if ($new !== $confirm) {
        $err = 'New password and confirmation do not match.';
    } else {
        $msg = admin_password_change($pdo, $current, $new);
        if ($msg !== '') {
            $err = $msg;
        } else {
            $ok = 'Password updated. Use your new password next time you sign in.';
        }
    }
}

admin_layout_start('Account', 'account', 'Account & password');
?>

      <?php if ($err !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($ok !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($ok, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <p class="admin-lead-block" style="margin-bottom: 24px;">
        Set a strong password here — it is stored as a secure hash in the database. If no database password is set yet, your
        <code class="admin-code">config/admin.php</code> (or <code class="admin-code">JERSEY_ADMIN_PASS</code>) value still works until you change it below.
      </p>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Change password</h2>
        </div>
        <div class="admin-panel__body" style="padding: 20px;">
          <form method="post" action="account.php" class="admin-inventory-form" autocomplete="on">
            <div class="admin-form-row">
              <label for="cur-pw">Current password</label>
              <input id="cur-pw" name="current_password" type="password" class="admin-input admin-input--wide" required autocomplete="current-password" />
            </div>
            <div class="admin-form-row">
              <label for="new-pw">New password</label>
              <input id="new-pw" name="new_password" type="password" class="admin-input admin-input--wide" required minlength="8" autocomplete="new-password" />
              <p class="admin-hint-inline">At least 8 characters.</p>
            </div>
            <div class="admin-form-row">
              <label for="conf-pw">Confirm new password</label>
              <input id="conf-pw" name="confirm_password" type="password" class="admin-input admin-input--wide" required minlength="8" autocomplete="new-password" />
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Update password</button>
          </form>
        </div>
      </div>

<?php
admin_layout_end();
