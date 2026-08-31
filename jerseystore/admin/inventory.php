<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/product_uploads.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$redirect = static function (string $query = ''): void {
    header('Location: inventory.php' . $query);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['inventory_action'] ?? '');

    if ($action === 'add') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceRaw = trim((string) ($_POST['price'] ?? ''));
        $stock = (int) ($_POST['stock_qty'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);

        $nameLen = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($name === '' || $nameLen > 200) {
            $_SESSION['admin_flash_error'] = 'Enter a valid name (max 200 characters).';
            $redirect();
        }
        if ($price === false || $price < 0 || $price > 99999999.99) {
            $_SESSION['admin_flash_error'] = 'Enter a valid price.';
            $redirect();
        }
        if ($stock < 0 || $stock > 2147483647) {
            $_SESSION['admin_flash_error'] = 'Stock quantity must be zero or positive.';
            $redirect();
        }

        $paths = product_save_uploaded_images_field('images');
        if ($paths === []) {
            $_SESSION['admin_flash_error'] = 'Upload at least one photo (JPG, PNG, or WebP, max 5 MB each).';
            $redirect();
        }

        $cover = $paths[0];
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, description, price, image, stock_qty, is_active)
                 VALUES (:n,:d,:p,:img,:sq,:ia)'
            );
            $stmt->execute([
                'n' => $name,
                'd' => $description === '' ? null : $description,
                'p' => round($price, 2),
                'img' => $cover,
                'sq' => $stock,
                'ia' => $isActive,
            ]);
            $newId = (int) $pdo->lastInsertId();
            $insPi = $pdo->prepare(
                'INSERT INTO product_images (product_id, path, sort_order) VALUES (:pid,:path,:so)'
            );
            foreach ($paths as $i => $path) {
                $insPi->execute(['pid' => $newId, 'path' => $path, 'so' => $i]);
            }
            product_sync_cover_from_gallery($pdo, $newId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($paths as $path) {
                product_unlink_if_uploaded($path);
            }
            $_SESSION['admin_flash_error'] = 'Could not save the jersey. Try again.';
            $redirect();
        }

        $_SESSION['admin_flash'] = 'Jersey added.';
        unset($_SESSION['admin_flash_error']);
        $redirect();
    }

    if ($action === 'update') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceRaw = trim((string) ($_POST['price'] ?? ''));
        $stock = (int) ($_POST['stock_qty'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);

        if ($id <= 0 || admin_fetch_product_by_id_admin($pdo, $id) === null) {
            $_SESSION['admin_flash_error'] = 'Product not found.';
            $redirect();
        }
        $nameLen = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($name === '' || $nameLen > 200) {
            $_SESSION['admin_flash_error'] = 'Enter a valid name (max 200 characters).';
            $redirect('?edit=' . $id);
        }
        if ($price === false || $price < 0 || $price > 99999999.99) {
            $_SESSION['admin_flash_error'] = 'Enter a valid price.';
            $redirect('?edit=' . $id);
        }
        if ($stock < 0 || $stock > 2147483647) {
            $_SESSION['admin_flash_error'] = 'Stock quantity must be zero or positive.';
            $redirect('?edit=' . $id);
        }

        $newPaths = product_save_uploaded_images_field('images');
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'UPDATE products SET name=:n, description=:d, price=:p, stock_qty=:sq, is_active=:ia WHERE id=:id'
            );
            $stmt->execute([
                'n' => $name,
                'd' => $description === '' ? null : $description,
                'p' => round($price, 2),
                'sq' => $stock,
                'ia' => $isActive,
                'id' => $id,
            ]);

            if ($newPaths !== []) {
                $stmtMax = $pdo->prepare(
                    'SELECT COALESCE(MAX(sort_order), -1) FROM product_images WHERE product_id = :pid'
                );
                $stmtMax->execute(['pid' => $id]);
                $maxSo = (int) $stmtMax->fetchColumn();
                $insPi = $pdo->prepare(
                    'INSERT INTO product_images (product_id, path, sort_order) VALUES (:pid,:path,:so)'
                );
                foreach ($newPaths as $j => $path) {
                    $insPi->execute(['pid' => $id, 'path' => $path, 'so' => $maxSo + 1 + $j]);
                }
            }

            product_sync_cover_from_gallery($pdo, $id);
            $rows = fetch_product_images_rows($pdo, $id);
            if ($rows === []) {
                $pdo->rollBack();
                foreach ($newPaths as $path) {
                    product_unlink_if_uploaded($path);
                }
                $_SESSION['admin_flash_error'] = 'Each jersey needs at least one photo. Upload an image or restore from backup.';
                $redirect('?edit=' . $id);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($newPaths as $path) {
                product_unlink_if_uploaded($path);
            }
            $_SESSION['admin_flash_error'] = 'Could not update the jersey. Try again.';
            $redirect('?edit=' . $id);
        }

        $_SESSION['admin_flash'] = 'Jersey updated.';
        unset($_SESSION['admin_flash_error']);
        $redirect('?edit=' . $id);
    }

    if ($action === 'remove_product_image') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $product = $id > 0 ? admin_fetch_product_by_id_admin($pdo, $id) : null;
        if ($product === null || $imageId <= 0) {
            $_SESSION['admin_flash_error'] = 'Invalid request.';
            $redirect($id > 0 ? '?edit=' . $id : '');
        }
        $stmt = $pdo->prepare(
            'SELECT id, path FROM product_images WHERE id = :iid AND product_id = :pid LIMIT 1'
        );
        $stmt->execute(['iid' => $imageId, 'pid' => $id]);
        $row = $stmt->fetch();
        if ($row === false) {
            $_SESSION['admin_flash_error'] = 'Image not found.';
            $redirect('?edit=' . $id);
        }
        $cstmt = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = :pid');
        $cstmt->execute(['pid' => $id]);
        if ((int) $cstmt->fetchColumn() <= 1) {
            $_SESSION['admin_flash_error'] = 'Keep at least one photo per jersey.';
            $redirect('?edit=' . $id);
        }

        $path = (string) $row['path'];
        $pdo->prepare('DELETE FROM product_images WHERE id = :id')->execute(['id' => $imageId]);
        product_unlink_if_uploaded($path);
        product_renumber_image_sort_orders($pdo, $id);

        $_SESSION['admin_flash'] = 'Photo removed.';
        unset($_SESSION['admin_flash_error']);
        $redirect('?edit=' . $id);
    }

    if ($action === 'set_cover_image') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        if ($id <= 0 || $imageId <= 0 || admin_fetch_product_by_id_admin($pdo, $id) === null) {
            $_SESSION['admin_flash_error'] = 'Invalid request.';
            $redirect();
        }
        $rows = fetch_product_images_rows($pdo, $id);
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        if (!in_array($imageId, $ids, true)) {
            $_SESSION['admin_flash_error'] = 'Image not found.';
            $redirect('?edit=' . $id);
        }
        $rest = array_values(array_filter($ids, static fn (int $x): bool => $x !== $imageId));
        $newOrder = array_merge([$imageId], $rest);
        $upd = $pdo->prepare('UPDATE product_images SET sort_order = :so WHERE id = :iid');
        foreach ($newOrder as $so => $iid) {
            $upd->execute(['so' => $so, 'iid' => $iid]);
        }
        product_sync_cover_from_gallery($pdo, $id);

        $_SESSION['admin_flash'] = 'Cover photo updated.';
        unset($_SESSION['admin_flash_error']);
        $redirect('?edit=' . $id);
    }

    if ($action === 'stock') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $stock = (int) ($_POST['stock_qty'] ?? 0);
        if ($id <= 0 || admin_fetch_product_by_id_admin($pdo, $id) === null) {
            $_SESSION['admin_flash_error'] = 'Product not found.';
            $redirect();
        }
        if ($stock < 0 || $stock > 2147483647) {
            $_SESSION['admin_flash_error'] = 'Invalid stock quantity.';
            $redirect();
        }
        $u = $pdo->prepare('UPDATE products SET stock_qty = :sq WHERE id = :id');
        $u->execute(['sq' => $stock, 'id' => $id]);
        $_SESSION['admin_flash'] = 'Stock updated.';
        unset($_SESSION['admin_flash_error']);
        $redirect();
    }

    if ($action === 'toggle_active') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $row = $id > 0 ? admin_fetch_product_by_id_admin($pdo, $id) : null;
        if ($row === null) {
            $_SESSION['admin_flash_error'] = 'Product not found.';
            $redirect();
        }
        $next = (int) $row['is_active'] === 1 ? 0 : 1;
        $u = $pdo->prepare('UPDATE products SET is_active = :ia WHERE id = :id');
        $u->execute(['ia' => $next, 'id' => $id]);
        $_SESSION['admin_flash'] = $next === 1 ? 'Jersey is visible on the storefront again.' : 'Jersey hidden from the storefront.';
        unset($_SESSION['admin_flash_error']);
        $redirect();
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['product_id'] ?? 0);
        if ($id <= 0 || admin_fetch_product_by_id_admin($pdo, $id) === null) {
            $_SESSION['admin_flash_error'] = 'Product not found.';
            $redirect();
        }
        $orders = admin_count_order_items_for_product($pdo, $id);
        if ($orders > 0) {
            $u = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = :id');
            $u->execute(['id' => $id]);
            $_SESSION['admin_flash'] = 'This jersey has order history — it was hidden from the store instead of deleted.';
            unset($_SESSION['admin_flash_error']);
            $redirect();
        }
        $paths = product_collect_all_image_paths($pdo, $id);
        $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $id]);
        foreach ($paths as $p) {
            product_unlink_if_uploaded($p);
        }
        $_SESSION['admin_flash'] = 'Jersey removed from the database.';
        unset($_SESSION['admin_flash_error']);
        $redirect();
    }

    $redirect();
}

$editId = (int) ($_GET['edit'] ?? 0);
$editProduct = $editId > 0 ? admin_fetch_product_by_id_admin($pdo, $editId) : null;
if ($editId > 0 && $editProduct === null) {
    $_SESSION['admin_flash_error'] = 'That product could not be loaded.';
    header('Location: inventory.php');
    exit;
}

$editImages = [];
if ($editProduct !== null) {
    product_ensure_gallery_from_legacy($pdo, $editId, (string) $editProduct['image']);
    $editImages = fetch_product_images_rows($pdo, $editId);
}

$products = admin_fetch_products_inventory($pdo);

$flash = $_SESSION['admin_flash'] ?? '';
$flash_err = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash'], $_SESSION['admin_flash_error']);

admin_layout_start('Inventory', 'inventory', 'Jerseys & stock');
?>

      <?php if ($flash_err !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flash_err, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <p class="admin-lead-block">
        Add jerseys with <strong style="color: var(--admin-text);">one or more photos</strong> (JPG, PNG, WebP — max 5 MB each). Stock <strong>0</strong> shows as
        <strong style="color: var(--admin-danger);">sold out</strong>. Use <em>Hide</em> to remove from the shop without deleting history.
      </p>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title"><?= $editProduct ? 'Edit jersey' : 'Add jersey' ?></h2>
          <?php if ($editProduct) { ?>
            <a class="admin-panel__action" href="inventory.php">Cancel edit</a>
          <?php } ?>
        </div>
        <div class="admin-panel__body" style="padding: 20px;">
          <?php if ($editProduct) {
              $ep = $editProduct;
              $eid = (int) $ep['id'];
              ?>
          <form method="post" action="inventory.php?edit=<?= $eid ?>" enctype="multipart/form-data" class="admin-inventory-form">
            <input type="hidden" name="inventory_action" value="update" />
            <input type="hidden" name="product_id" value="<?= $eid ?>" />
            <div class="admin-form-row">
              <label for="edit-name">Name</label>
              <input id="edit-name" name="name" type="text" class="admin-input admin-input--wide" required maxlength="200" value="<?= htmlspecialchars((string) $ep['name'], ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="admin-form-row">
              <label for="edit-desc">Description</label>
              <textarea id="edit-desc" name="description" class="admin-input admin-input--wide admin-textarea" rows="4"><?= htmlspecialchars((string) ($ep['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="admin-form-row admin-form-row--split">
              <div>
                <label for="edit-price">Price (Rs.)</label>
                <input id="edit-price" name="price" type="text" class="admin-input" inputmode="decimal" required value="<?= htmlspecialchars((string) $ep['price'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div>
                <label for="edit-stock">Stock quantity</label>
                <input id="edit-stock" name="stock_qty" type="number" class="admin-input admin-input--qty" min="0" max="2147483647" required value="<?= (int) $ep['stock_qty'] ?>" />
              </div>
            </div>

            <div class="admin-form-row">
              <span class="admin-field-label">Photos</span>
              <p class="admin-hint-inline">First photo is the storefront cover. Use “Make cover” to change which image shows in the grid and cart.</p>
              <ul class="admin-gallery-list">
                <?php foreach ($editImages as $idx => $im) {
                    $iid = (int) $im['id'];
                    $ipath = (string) $im['path'];
                    $isCover = $idx === 0;
                    ?>
                <li class="admin-gallery-item">
                  <img src="<?= htmlspecialchars('../' . $ipath, ENT_QUOTES, 'UTF-8') ?>" alt="" class="admin-gallery-thumb" width="72" height="72" loading="lazy" />
                  <div class="admin-gallery-meta">
                    <?php if ($isCover) { ?>
                      <span class="admin-badge admin-badge--delivered">Cover</span>
                    <?php } else { ?>
                      <form method="post" action="inventory.php?edit=<?= $eid ?>" class="admin-inline-form">
                        <input type="hidden" name="inventory_action" value="set_cover_image" />
                        <input type="hidden" name="product_id" value="<?= $eid ?>" />
                        <input type="hidden" name="image_id" value="<?= $iid ?>" />
                        <button type="submit" class="admin-btn admin-btn--sm admin-btn--ghost">Make cover</button>
                      </form>
                    <?php } ?>
                    <form method="post" action="inventory.php?edit=<?= $eid ?>" class="admin-inline-form" onsubmit="return <?= count($editImages) > 1 ? 'true' : 'false' ?> && confirm('Remove this photo?');">
                      <input type="hidden" name="inventory_action" value="remove_product_image" />
                      <input type="hidden" name="product_id" value="<?= $eid ?>" />
                      <input type="hidden" name="image_id" value="<?= $iid ?>" />
                      <button type="submit" class="admin-btn admin-btn--sm admin-btn--danger"<?= count($editImages) <= 1 ? ' disabled title="Keep at least one photo"' : '' ?>>Remove</button>
                    </form>
                  </div>
                </li>
                <?php } ?>
              </ul>
            </div>

            <div class="admin-form-row">
              <label for="edit-more-img">Add more photos</label>
              <input id="edit-more-img" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="admin-file-input" />
            </div>
            <div class="admin-form-row">
              <label class="admin-check">
                <input type="checkbox" name="is_active" value="1"<?= (int) $ep['is_active'] === 1 ? ' checked' : '' ?> />
                Visible on storefront
              </label>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Save changes</button>
          </form>
          <?php } else { ?>
          <form method="post" action="inventory.php" enctype="multipart/form-data" class="admin-inventory-form">
            <input type="hidden" name="inventory_action" value="add" />
            <div class="admin-form-row">
              <label for="add-name">Name</label>
              <input id="add-name" name="name" type="text" class="admin-input admin-input--wide" required maxlength="200" />
            </div>
            <div class="admin-form-row">
              <label for="add-desc">Description</label>
              <textarea id="add-desc" name="description" class="admin-input admin-input--wide admin-textarea" rows="4"></textarea>
            </div>
            <div class="admin-form-row admin-form-row--split">
              <div>
                <label for="add-price">Price (Rs.)</label>
                <input id="add-price" name="price" type="text" class="admin-input" inputmode="decimal" required placeholder="1899" />
              </div>
              <div>
                <label for="add-stock">Stock quantity</label>
                <input id="add-stock" name="stock_qty" type="number" class="admin-input admin-input--qty" min="0" max="2147483647" value="0" />
              </div>
            </div>
            <div class="admin-form-row">
              <label for="add-img">Photos <span style="color: var(--admin-danger);">*</span></label>
              <input id="add-img" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="admin-file-input" />
              <p class="admin-hint-inline">Select one or more files. The first image becomes the main storefront photo.</p>
            </div>
            <div class="admin-form-row">
              <label class="admin-check">
                <input type="checkbox" name="is_active" value="1" checked />
                Visible on storefront
              </label>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Add jersey</button>
          </form>
          <?php } ?>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">All jerseys</h2>
          <span style="font-size: 13px; color: var(--admin-muted);"><?= count($products) ?> product(s)</span>
        </div>
        <div class="admin-panel__body">
          <?php if ($products === []) { ?>
            <p class="admin-empty" style="padding: 24px;">No products yet. Add one above.</p>
          <?php } else { ?>
          <div class="admin-table-wrap">
            <table class="admin-table admin-inventory-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Image</th>
                  <th>Name</th>
                  <th>Price</th>
                  <th>Stock</th>
                  <th>Availability</th>
                  <th>Storefront</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($products as $p) {
                    $pid = (int) $p['id'];
                    $stock = (int) $p['stock_qty'];
                    $soldOut = $stock < 1;
                    $low = !$soldOut && $stock <= 5;
                    $active = (int) $p['is_active'] === 1;
                    $img = (string) $p['image'];
                    ?>
                <tr>
                  <td class="admin-mono"><?= $pid ?></td>
                  <td>
                    <img src="<?= htmlspecialchars('../' . $img, ENT_QUOTES, 'UTF-8') ?>" alt="" class="admin-inventory-thumb" loading="lazy" width="44" height="44" />
                  </td>
                  <td>
                    <strong><?= htmlspecialchars((string) $p['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                  </td>
                  <td><?= htmlspecialchars(format_npr((float) $p['price']), ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <form method="post" action="inventory.php" class="admin-stock-inline">
                      <input type="hidden" name="inventory_action" value="stock" />
                      <input type="hidden" name="product_id" value="<?= $pid ?>" />
                      <input name="stock_qty" type="number" class="admin-input admin-input--qty" min="0" max="2147483647" value="<?= $stock ?>" aria-label="Stock for product <?= $pid ?>" />
                      <button type="submit" class="admin-btn admin-btn--sm admin-btn--ghost">Save</button>
                    </form>
                  </td>
                  <td>
                    <?php if ($soldOut) { ?>
                      <span class="admin-badge admin-badge--soldout">Sold out</span>
                    <?php } elseif ($low) { ?>
                      <span class="admin-badge admin-badge--lowstock">Low (≤5)</span>
                    <?php } else { ?>
                      <span class="admin-badge admin-badge--instock">In stock</span>
                    <?php } ?>
                  </td>
                  <td>
                    <?php if ($active) { ?>
                      <span class="admin-badge admin-badge--delivered">Visible</span>
                    <?php } else { ?>
                      <span class="admin-badge admin-badge--cancelled">Hidden</span>
                    <?php } ?>
                  </td>
                  <td>
                    <div class="admin-inventory-actions">
                      <a href="inventory.php?edit=<?= $pid ?>">Edit</a>
                      <form method="post" action="inventory.php" class="admin-inline-form">
                        <input type="hidden" name="inventory_action" value="toggle_active" />
                        <input type="hidden" name="product_id" value="<?= $pid ?>" />
                        <button type="submit" class="admin-btn admin-btn--sm admin-btn--ghost"><?= $active ? 'Hide' : 'Show' ?></button>
                      </form>
                      <form method="post" action="inventory.php" class="admin-inline-form" onsubmit="return confirm('Delete this jersey permanently? If it was ever ordered, it will be hidden instead.');">
                        <input type="hidden" name="inventory_action" value="delete" />
                        <input type="hidden" name="product_id" value="<?= $pid ?>" />
                        <button type="submit" class="admin-btn admin-btn--sm admin-btn--danger">Remove</button>
                      </form>
                    </div>
                  </td>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
          <?php } ?>
        </div>
      </div>

<?php
admin_layout_end();
