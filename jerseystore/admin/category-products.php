<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$id = (int) ($_GET['id'] ?? 0);
$cat = $id > 0 ? admin_fetch_category_by_id($pdo, $id) : null;
if ($cat === null) {
    header('Location: store-categories.php');
    exit;
}

$slug = (string) $cat['slug'];
if ($slug === 'trending') {
    admin_layout_start('Category products', 'store-cats', 'Trending');
    ?>
      <div class="admin-flash admin-flash--err">The Trending section is filled automatically from order history. You do not assign products here.</div>
      <p><a href="store-categories.php">← Back to categories</a></p>
    <?php
    admin_layout_end();
    exit;
}

$products = fetch_all_products_for_admin($pdo);
$selected = fetch_product_ids_for_category($pdo, $id);
$selSet = array_fill_keys($selected, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = array_map('intval', $_POST['product_id'] ?? []);
    $validIds = array_column($products, 'id');
    $validSet = array_fill_keys(array_map('intval', $validIds), true);
    $clean = [];
    foreach ($ids as $pid) {
        if (isset($validSet[$pid])) {
            $clean[] = $pid;
        }
    }
    $clean = array_values(array_unique($clean));
    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM product_category WHERE category_id = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO product_category (product_id, category_id) VALUES (?, ?)');
        foreach ($clean as $pid) {
            $ins->execute([$pid, $id]);
        }
        $pdo->commit();
        $_SESSION['admin_flash'] = 'Product assignments saved.';
        unset($_SESSION['admin_flash_error']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['admin_flash_error'] = 'Could not save assignments.';
    }
    header('Location: category-products.php?id=' . $id);
    exit;
}

$flash = $_SESSION['admin_flash'] ?? '';
$flashErr = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash'], $_SESSION['admin_flash_error']);

admin_layout_start('Category products', 'store-cats', (string) $cat['name']);
?>

      <?php if ($flashErr !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flashErr, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <p style="margin: 0 0 16px;">
        <a href="store-categories.php">← Categories</a>
      </p>
      <p class="admin-lead-block" style="margin-bottom: 20px;">
        Check every jersey that should appear in <strong><?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?></strong> on the homepage.
        This is separate from the “Featured placements” screen (best selling / retro / in stock).
      </p>

      <form method="post" action="category-products.php?id=<?= $id ?>" class="admin-matrix-form">
        <div class="admin-panel">
          <div class="admin-panel__head">
            <h2 class="admin-panel__title">Products in this category</h2>
          </div>
          <div class="admin-panel__body">
            <div class="admin-matrix-scroll">
              <table class="admin-matrix">
                <thead>
                  <tr>
                    <th>Include</th>
                    <th>Product</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($products as $p) {
                      $pid = (int) $p['id'];
                      ?>
                  <tr>
                    <td class="admin-cb"><input type="checkbox" name="product_id[]" value="<?= $pid ?>"<?= isset($selSet[$pid]) ? ' checked' : '' ?> /></td>
                    <td><?= htmlspecialchars((string) $p['name'], ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <button type="submit" class="admin-btn admin-btn--primary" style="margin-top: 20px;">Save assignments</button>
      </form>

<?php
admin_layout_end();
