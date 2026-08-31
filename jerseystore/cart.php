<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_tracking.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $return = (string) ($_POST['return'] ?? 'cart.php');

    if ($action === 'add') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        $product = $pid > 0 ? fetch_product_by_id($pdo, $pid) : null;
        if (!$product) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Product not found.'];
        } else {
            $stock = (int) $product['stock_qty'];
            $current = (int) ($_SESSION['cart'][$pid] ?? 0);
            if ($stock < 1) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'That item is sold out.'];
            } elseif ($current + $qty > $stock) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Not enough stock for that quantity.'];
            } else {
                cart_add($pid, $qty);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Added to your cart.'];
            }
        }
        $safeReturn = 'cart.php';
        if (preg_match('/^index\\.php(?:#[a-z0-9\\-]+)?$/i', $return)) {
            $safeReturn = $return;
        }
        header('Location: ' . $safeReturn);
        exit;
    }

    if ($action === 'update') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(0, (int) ($_POST['qty'] ?? 0));
        $product = $pid > 0 ? fetch_product_by_id($pdo, $pid) : null;
        if (!$product) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Product not found.'];
        } else {
            $stock = (int) $product['stock_qty'];
            if ($qty > $stock) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Quantity exceeds available stock.'];
            } else {
                cart_set_qty($pid, $qty);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Cart updated.'];
            }
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        if ($pid > 0) {
            cart_remove($pid);
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Item removed from cart.'];
        header('Location: cart.php');
        exit;
    }
}

$pageTitle = 'Your Cart | Jersey Doko';
$nav_categories = fetch_categories($pdo);
$lines = fetch_cart_lines($pdo, $_SESSION['cart']);
$subtotal = 0.0;
foreach ($lines as $ln) {
    $subtotal += $ln['price'] * $ln['qty'];
}

$panel_prefill_code = preg_replace('/\D/', '', (string) ($_GET['code'] ?? ''));
if (strlen($panel_prefill_code) > 6) {
    $panel_prefill_code = substr($panel_prefill_code, 0, 6);
}

$track_panel_error = null;
$track_panel_order = null;
$track_panel_items = [];
if (isset($_GET['code']) && trim((string) ($_GET['code'] ?? '')) !== '') {
    $rawTrack = trim((string) ($_GET['code'] ?? ''));
    $norm = normalize_tracking_code($rawTrack);
    if ($norm === null) {
        $track_panel_error = 'format';
    } else {
        $track_panel_order = fetch_order_by_tracking_code($pdo, $norm);
        if ($track_panel_order === null) {
            $track_panel_error = 'notfound';
        } else {
            $track_panel_items = fetch_order_items_for_tracking($pdo, (int) $track_panel_order['id']);
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

  <div class="page-inner cart-page-wrap">
    <h1>Your Cart</h1>

    <?php if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $cls = ($f['type'] ?? '') === 'success' ? 'flash-success' : 'flash-error';
        ?>
    <div class="flash <?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>">
      <?= htmlspecialchars((string) ($f['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php } ?>

    <div class="cart-layout">
      <div class="cart-main">
        <?php if ($lines === []) { ?>
          <p style="color:#ccc;">Your cart is empty. <a href="index.php" style="color:#00ffae;">Continue shopping</a>.</p>
        <?php } else { ?>
          <table class="cart-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Image</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Line</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($lines as $ln) {
                $lineTotal = $ln['price'] * $ln['qty'];
                ?>
              <tr>
                <td><?= htmlspecialchars((string) $ln['name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><img class="cart-thumb" src="<?= htmlspecialchars((string) $ln['image'], ENT_QUOTES, 'UTF-8') ?>" alt="" /></td>
                <td><?= htmlspecialchars(format_npr($ln['price']), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <form method="post" action="cart.php" class="cart-actions">
                    <input type="hidden" name="action" value="update" />
                    <input type="hidden" name="product_id" value="<?= (int) $ln['product_id'] ?>" />
                    <input class="qty-input" type="number" name="qty" min="0" max="<?= (int) $ln['stock_qty'] ?>" value="<?= (int) $ln['qty'] ?>" />
                    <button type="submit" class="btn-secondary">Update</button>
                  </form>
                </td>
                <td><?= htmlspecialchars(format_npr($lineTotal), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <form method="post" action="cart.php" onsubmit="return confirm('Remove this item?');">
                    <input type="hidden" name="action" value="remove" />
                    <input type="hidden" name="product_id" value="<?= (int) $ln['product_id'] ?>" />
                    <button type="submit" class="btn-danger">Remove</button>
                  </form>
                </td>
              </tr>
            <?php } ?>
            </tbody>
          </table>

          <div class="checkout-summary">
            <div class="row-between">
              <span style="color:#ccc;">Subtotal</span>
              <span class="total-line"><?= htmlspecialchars(format_npr($subtotal), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p style="color:#888;font-size:0.9rem;margin-top:12px;">Delivery can be arranged after order confirmation.</p>
            <div style="margin-top:20px;">
              <a class="buy-button" href="checkout.php" style="display:inline-block;width:auto;text-decoration:none;">Proceed to checkout</a>
            </div>
          </div>
        <?php } ?>
      </div>

      <?php require __DIR__ . '/includes/track_panel.php'; ?>
    </div>
  </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
