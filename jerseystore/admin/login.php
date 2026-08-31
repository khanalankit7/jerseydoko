<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once __DIR__ . '/includes/layout.php';

if (!empty($_SESSION['jersey_admin'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = (string) ($_POST['password'] ?? '');
    $legacyConfigured = $admin_password !== '';
    $hashInDb = admin_get_setting($pdo, 'admin_password_hash', '') !== '';
    if (!$legacyConfigured && !$hashInDb) {
        $error = 'Set a non-empty password in config/admin.php (or JERSEY_ADMIN_PASS), or set a password once the database is updated.';
    } elseif (admin_verify_login_password($pdo, $pass)) {
        $_SESSION['jersey_admin'] = 1;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid password.';
    }
}

admin_login_layout_start('Sign in');
?>

<div class="admin-login-page">
  <div class="admin-login-card">
    <h1>Jersey Doko</h1>
    <p class="admin-lead">Sign in to the store dashboard — orders, fulfillment, and homepage sections.</p>
    <?php if ($error !== '') { ?>
      <div class="admin-flash admin-flash--err" style="margin-bottom: 20px;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php } ?>
    <form method="post" action="login.php" class="admin-login-form" autocomplete="on">
      <label for="admin-pass">Password</label>
      <input id="admin-pass" name="password" type="password" required autocomplete="current-password" />
      <button type="submit" class="admin-btn admin-btn--primary">Sign in</button>
    </form>
    <p class="admin-hint">After signing in, use <strong>Account &amp; password</strong> in the admin sidebar to set a secure password (stored in the database).</p>
  </div>
</div>

<?php
admin_login_layout_end();
