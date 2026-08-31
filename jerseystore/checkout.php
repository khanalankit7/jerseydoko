<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_tracking.php';

$lines = fetch_cart_lines($pdo, $_SESSION['cart']);
$subtotal = 0.0;
foreach ($lines as $ln) {
    $subtotal += $ln['price'] * $ln['qty'];
}

$allowedPay = order_allowed_payment_methods();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($lines === []) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Your cart is empty.'];
        header('Location: cart.php');
        exit;
    }

    $name = trim((string) ($_POST['customer_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $paymentMethod = strtolower(trim((string) ($_POST['payment_method'] ?? '')));

    if ($name === '' || $email === '' || $phone === '' || $address === '') {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please fill in all fields.'];
        header('Location: checkout.php');
        exit;
    }

    if (!in_array($paymentMethod, $allowedPay, true)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please select a valid payment option.'];
        header('Location: checkout.php');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please enter a valid email address.'];
        header('Location: checkout.php');
        exit;
    }

    foreach ($lines as $ln) {
        if ($ln['qty'] > $ln['stock_qty']) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'One or more items no longer have enough stock. Update your cart and try again.'];
            header('Location: cart.php');
            exit;
        }
    }

    try {
        $pdo->beginTransaction();

        $trackingCode = allocate_tracking_code($pdo);

        $stmt = $pdo->prepare(
            'INSERT INTO orders (tracking_code, customer_name, email, phone, address, total, payment_method, status)
             VALUES (:tc,:n,:e,:p,:a,:t,:pm,:s)'
        );
        $stmt->execute([
            'tc' => $trackingCode,
            'n' => $name,
            'e' => $email,
            'p' => $phone,
            'a' => $address,
            't' => $subtotal,
            'pm' => $paymentMethod,
            's' => 'pending',
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, qty, unit_price) VALUES (:oid,:pid,:q,:up)'
        );
        $stockStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - :q WHERE id = :id AND stock_qty >= :q2');

        foreach ($lines as $ln) {
            $pid = (int) $ln['product_id'];
            $q = (int) $ln['qty'];
            $stockStmt->execute(['q' => $q, 'id' => $pid, 'q2' => $q]);
            if ($stockStmt->rowCount() !== 1) {
                throw new RuntimeException('Stock conflict');
            }
            $itemStmt->execute([
                'oid' => $orderId,
                'pid' => $pid,
                'q' => $q,
                'up' => $ln['price'],
            ]);
        }

        $pdo->commit();
        $_SESSION['cart'] = [];
        header('Location: order-success.php?track=' . rawurlencode($trackingCode));
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Could not complete checkout. Please try again.'];
        header('Location: checkout.php');
        exit;
    }
}

if ($lines === []) {
    header('Location: cart.php');
    exit;
}

$pageTitle = 'Checkout | Jersey Doko';
$nav_categories = fetch_categories($pdo);

require_once __DIR__ . '/includes/header.php';
?>

  <div class="page-inner">
    <h1>Checkout</h1>

    <?php if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $cls = ($f['type'] ?? '') === 'success' ? 'flash-success' : 'flash-error';
        ?>
    <div class="flash <?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>">
      <?= htmlspecialchars((string) ($f['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php } ?>

    <form class="checkout-form" method="post" action="checkout.php" id="checkout-form">
      <label for="customer_name">Full name</label>
      <input id="customer_name" name="customer_name" type="text" required autocomplete="name" />

      <label for="email">Email</label>
      <input id="email" name="email" type="email" required autocomplete="email" />

      <label for="phone">Phone</label>
      <input id="phone" name="phone" type="tel" required autocomplete="tel" placeholder="e.g. 98xxxxxxxx" />

      <label for="address">Delivery address</label>
      <textarea id="address" name="address" required autocomplete="street-address" placeholder="City, area, landmark"></textarea>

      <fieldset class="checkout-payment-fieldset">
        <legend class="checkout-payment-legend">Payment method</legend>
        <p class="checkout-payment-intro">Choose how you will pay. For eSewa or bank transfer, scan the QR code and use your <strong>tracking number</strong> as the payment note when you complete the order.</p>

        <label class="checkout-pay-row">
          <input type="radio" name="payment_method" value="cod" checked />
          <span><strong>Cash on delivery</strong> — Pay when your order arrives.</span>
        </label>

        <label class="checkout-pay-row">
          <input type="radio" name="payment_method" value="esewa" />
          <span><strong>Online — eSewa</strong> — Pay before delivery via eSewa. NOTE-Take the screensort of the QR and pay after confirming order, Write Tracking Number in Remarks</span>
        </label>
        <div id="checkout-qr-esewa" class="checkout-pay-qr" hidden>
          <p class="checkout-qr-hint">Scan with the eSewa app. Amount: <strong><?= htmlspecialchars(format_npr($subtotal), ENT_QUOTES, 'UTF-8') ?></strong></p>
          <img src="esewa.jpg" alt="eSewa QR code for payment" class="checkout-qr-img" width="240" height="240" loading="lazy" />
        </div>

        <label class="checkout-pay-row">
          <input type="radio" name="payment_method" value="bank_transfer" />
          <span><strong>Online — Bank transfer</strong> — Transfer from your bank app.NOTE-Take the screensort of the QR and pay after confirming order, Write Tracking Number in Remarks</span>
        </label>
        <div id="checkout-qr-bank" class="checkout-pay-qr" hidden>
          <p class="checkout-qr-hint">Scan for account details. Amount: <strong><?= htmlspecialchars(format_npr($subtotal), ENT_QUOTES, 'UTF-8') ?></strong></p>
          <img src="bank.jpg" alt="Bank transfer QR code" class="checkout-qr-img" width="240" height="240" loading="lazy" />
        </div>
      </fieldset>

      <div class="checkout-summary">
        <div class="row-between">
          <span style="color:#ccc;">Order total</span>
          <span class="total-line"><?= htmlspecialchars(format_npr($subtotal), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </div>

      <div style="margin-top:24px;">
        <button type="submit" class="buy-button" style="width:auto;">Place order</button>
        <a href="cart.php" class="btn-secondary" style="display:inline-block;margin-left:12px;text-decoration:none;line-height:1.2;">Back to cart</a>
      </div>
    </form>
  </div>

  <script>
  (function () {
    var form = document.getElementById('checkout-form');
    if (!form) return;
    var qe = document.getElementById('checkout-qr-esewa');
    var qb = document.getElementById('checkout-qr-bank');
    function sync() {
      var c = form.querySelector('input[name="payment_method"]:checked');
      var v = c ? c.value : 'cod';
      if (qe) qe.hidden = v !== 'esewa';
      if (qb) qb.hidden = v !== 'bank_transfer';
    }
    form.querySelectorAll('input[name="payment_method"]').forEach(function (r) {
      r.addEventListener('change', sync);
    });
    sync();
  })();
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
