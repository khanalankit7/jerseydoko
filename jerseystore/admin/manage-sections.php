<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$slugToId = [];
$stmt = $pdo->query("SELECT id, slug FROM categories WHERE slug IN ('best-selling','retro','jerseys-in-stock')");
foreach ($stmt->fetchAll() as $row) {
    $slugToId[(string) $row['slug']] = (int) $row['id'];
}

$required = ['best-selling', 'retro', 'jerseys-in-stock'];
foreach ($required as $s) {
    if (!isset($slugToId[$s])) {
        exit('Missing category: ' . $s . '. Import database/schema.sql.');
    }
}

$products = fetch_all_products_for_admin($pdo);
$inBest = fetch_product_ids_for_category($pdo, $slugToId['best-selling']);
$inRetro = fetch_product_ids_for_category($pdo, $slugToId['retro']);
$inStock = fetch_product_ids_for_category($pdo, $slugToId['jerseys-in-stock']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $best = array_map('intval', $_POST['best'] ?? []);
    $retro = array_map('intval', $_POST['retro'] ?? []);
    $stock = array_map('intval', $_POST['stock'] ?? []);
    $validIds = array_column($products, 'id');
    $validSet = array_fill_keys(array_map('intval', $validIds), true);

    $sanitize = static function (array $ids) use ($validSet): array {
        $out = [];
        foreach ($ids as $id) {
            if (isset($validSet[$id])) {
                $out[] = $id;
            }
        }

        return array_values(array_unique($out));
    };

    $best = $sanitize($best);
    $retro = $sanitize($retro);
    $stock = $sanitize($stock);

    try {
        $pdo->beginTransaction();
        $del = $pdo->prepare('DELETE FROM product_category WHERE category_id = ?');
        foreach (['best-selling', 'retro', 'jerseys-in-stock'] as $slug) {
            $del->execute([$slugToId[$slug]]);
        }

        $ins = $pdo->prepare('INSERT INTO product_category (product_id, category_id) VALUES (?, ?)');
        foreach ($best as $pid) {
            $ins->execute([$pid, $slugToId['best-selling']]);
        }
        foreach ($retro as $pid) {
            $ins->execute([$pid, $slugToId['retro']]);
        }
        foreach ($stock as $pid) {
            $ins->execute([$pid, $slugToId['jerseys-in-stock']]);
        }

        $pdo->commit();
        $_SESSION['admin_flash'] = 'Assignments saved.';
        unset($_SESSION['admin_flash_error']);
        header('Location: manage-sections.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['admin_flash_error'] = 'Could not save. Try again.';
        header('Location: manage-sections.php');
        exit;
    }
}

$flash = $_SESSION['admin_flash'] ?? '';
$flash_err = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash'], $_SESSION['admin_flash_error']);

admin_layout_start('Homepage sections', 'sections', 'Homepage sections');
?>

      <?php if ($flash_err !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flash_err, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <p style="color: var(--admin-muted); margin: 0 0 20px; max-width: 720px; line-height: 1.55;">
        Choose which jerseys appear under <strong style="color: var(--admin-text);">Best Selling</strong>, <strong style="color: var(--admin-text);">Retro Kits</strong>, and <strong style="color: var(--admin-text);">In Stock</strong> on the storefront.
        <strong style="color: var(--admin-accent);">Trending</strong> is ranked automatically from order volume — no assignment here.
      </p>

      <form method="post" action="manage-sections.php" class="admin-matrix-form">
        <div class="admin-panel">
          <div class="admin-panel__head">
            <h2 class="admin-panel__title">Product visibility</h2>
          </div>
          <div class="admin-panel__body">
            <div class="admin-matrix-scroll">
              <table class="admin-matrix">
                <thead>
                  <tr>
                    <th>Product</th>
                    <th>Best selling</th>
                    <th>Retro</th>
                    <th>In stock</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($products as $p) {
                      $pid = (int) $p['id'];
                      ?>
                  <tr>
                    <td><?= htmlspecialchars((string) $p['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="admin-cb"><input type="checkbox" name="best[]" value="<?= $pid ?>"<?= in_array($pid, $inBest, true) ? ' checked' : '' ?> /></td>
                    <td class="admin-cb"><input type="checkbox" name="retro[]" value="<?= $pid ?>"<?= in_array($pid, $inRetro, true) ? ' checked' : '' ?> /></td>
                    <td class="admin-cb"><input type="checkbox" name="stock[]" value="<?= $pid ?>"<?= in_array($pid, $inStock, true) ? ' checked' : '' ?> /></td>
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
