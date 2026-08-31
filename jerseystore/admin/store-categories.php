<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/storefront_uploads.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$protected = admin_protected_category_slugs();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['cat_action'] ?? '');
    if ($action === 'add') {
        $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $sort = (int) ($_POST['sort_order'] ?? 0);
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) < 2 || strlen($slug) > 64) {
            $_SESSION['admin_flash_error'] = 'Slug must be 2–64 characters: lowercase letters, numbers, and hyphens only.';
            header('Location: store-categories.php');
            exit;
        }
        if (in_array($slug, $protected, true)) {
            $_SESSION['admin_flash_error'] = 'That slug is reserved for a built-in section.';
            header('Location: store-categories.php');
            exit;
        }
        if ($name === '' || strlen($name) > 120) {
            $_SESSION['admin_flash_error'] = 'Name is required (max 120 characters).';
            header('Location: store-categories.php');
            exit;
        }
        if (strlen($desc) > 500) {
            $_SESSION['admin_flash_error'] = 'Description is too long (max 500 characters).';
            header('Location: store-categories.php');
            exit;
        }
        $banner = 'banner2.jpg';
        if (!empty($_FILES['banner_file']) && ($_FILES['banner_file']['error'] ?? 0) !== UPLOAD_ERR_NO_FILE) {
            $up = storefront_save_image_upload($_FILES['banner_file'], 'categories');
            if ($up === null) {
                $_SESSION['admin_flash_error'] = 'Banner upload failed. Use JPG, PNG, or WebP (max 5 MB).';
                header('Location: store-categories.php');
                exit;
            }
            $banner = $up;
        }
        try {
            admin_insert_category($pdo, $slug, $name, $desc === '' ? null : $desc, $banner, max(0, $sort));
            $_SESSION['admin_flash'] = 'Category created. Assign products under “Products”.';
            unset($_SESSION['admin_flash_error']);
        } catch (Throwable $e) {
            $_SESSION['admin_flash_error'] = 'Could not create category. The slug may already exist.';
        }
        header('Location: store-categories.php');
        exit;
    }

    if ($action === 'update') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $cat = $id > 0 ? admin_fetch_category_by_id($pdo, $id) : null;
        if ($cat === null) {
            $_SESSION['admin_flash_error'] = 'Category not found.';
            header('Location: store-categories.php');
            exit;
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $sort = (int) ($_POST['sort_order'] ?? 0);
        if ($name === '' || strlen($name) > 120) {
            $_SESSION['admin_flash_error'] = 'Name is required (max 120 characters).';
            header('Location: store-categories.php?edit=' . $id);
            exit;
        }
        if (strlen($desc) > 500) {
            $_SESSION['admin_flash_error'] = 'Description is too long.';
            header('Location: store-categories.php?edit=' . $id);
            exit;
        }
        $banner = (string) $cat['banner_image'];
        if (!empty($_FILES['banner_file']) && ($_FILES['banner_file']['error'] ?? 0) !== UPLOAD_ERR_NO_FILE) {
            $up = storefront_save_image_upload($_FILES['banner_file'], 'categories');
            if ($up === null) {
                $_SESSION['admin_flash_error'] = 'Banner upload failed.';
                header('Location: store-categories.php?edit=' . $id);
                exit;
            }
            if (str_starts_with($banner, 'uploads/categories/')) {
                storefront_unlink_managed($banner);
            }
            $banner = $up;
        }
        admin_update_category($pdo, $id, $name, $desc === '' ? null : $desc, $banner, max(0, $sort));
        $_SESSION['admin_flash'] = 'Category updated.';
        unset($_SESSION['admin_flash_error']);
        header('Location: store-categories.php?edit=' . $id);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $row = $id > 0 ? admin_fetch_category_by_id($pdo, $id) : null;
        $bannerPath = $row !== null ? (string) $row['banner_image'] : '';
        if (!admin_delete_category_by_id($pdo, $id)) {
            $_SESSION['admin_flash_error'] = 'Cannot delete this category (missing or protected).';
        } else {
            if ($bannerPath !== '' && str_starts_with($bannerPath, 'uploads/categories/')) {
                storefront_unlink_managed($bannerPath);
            }
            $_SESSION['admin_flash'] = 'Category removed.';
            unset($_SESSION['admin_flash_error']);
        }
        header('Location: store-categories.php');
        exit;
    }

    header('Location: store-categories.php');
    exit;
}

$editId = (int) ($_GET['edit'] ?? 0);
$editCat = $editId > 0 ? admin_fetch_category_by_id($pdo, $editId) : null;
if ($editId > 0 && $editCat === null) {
    $_SESSION['admin_flash_error'] = 'Category not found.';
    header('Location: store-categories.php');
    exit;
}

$all = admin_fetch_all_categories($pdo);
$flash = $_SESSION['admin_flash'] ?? '';
$flashErr = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash'], $_SESSION['admin_flash_error']);

admin_layout_start('Categories', 'store-cats', 'Categories & banners');
?>

      <?php if ($flashErr !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flashErr, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <p class="admin-lead-block">
        Categories control each section on the homepage (except <strong>Trending</strong>, which is automatic). Banners appear at the top of each section. Slugs appear in URLs as <code class="admin-code">#your-slug</code>.
      </p>

      <?php if ($editCat) {
          $ec = $editCat;
          $eid = (int) $ec['id'];
          $slug = (string) $ec['slug'];
          $isProt = in_array($slug, $protected, true);
          ?>
      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Edit category</h2>
          <a class="admin-panel__action" href="store-categories.php">Cancel</a>
        </div>
        <div class="admin-panel__body" style="padding: 20px;">
          <p style="margin: 0 0 16px; color: var(--admin-muted); font-size: 14px;">
            Slug: <code class="admin-code"><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></code>
            <?php if ($isProt) { ?><span class="admin-badge admin-badge--delivered" style="margin-left:8px;">Core section</span><?php } ?>
          </p>
          <form method="post" action="store-categories.php?edit=<?= $eid ?>" enctype="multipart/form-data">
            <input type="hidden" name="cat_action" value="update" />
            <input type="hidden" name="category_id" value="<?= $eid ?>" />
            <div class="admin-form-row">
              <label for="e-name">Display name</label>
              <input id="e-name" name="name" type="text" class="admin-input admin-input--wide" required maxlength="120" value="<?= htmlspecialchars((string) $ec['name'], ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="admin-form-row">
              <label for="e-desc">Description</label>
              <textarea id="e-desc" name="description" class="admin-input admin-input--wide admin-textarea" rows="3" maxlength="500"><?= htmlspecialchars((string) ($ec['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="admin-form-row admin-form-row--split">
              <div>
                <label for="e-sort">Sort order</label>
                <input id="e-sort" name="sort_order" type="number" class="admin-input admin-input--qty" min="0" max="9999" value="<?= (int) $ec['sort_order'] ?>" />
              </div>
              <div>
                <label>Banner preview</label>
                <div class="admin-media-preview admin-media-preview--cat"><img src="<?= htmlspecialchars('../' . $ec['banner_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" /></div>
              </div>
            </div>
            <div class="admin-form-row">
              <label for="e-ban">New banner image</label>
              <input id="e-ban" type="file" name="banner_file" accept="image/jpeg,image/png,image/webp" class="admin-file-input" />
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Save category</button>
          </form>
          <p style="margin: 20px 0 0;">
            <a href="category-products.php?id=<?= $eid ?>">Manage products in this category →</a>
          </p>
        </div>
      </div>
      <?php } ?>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">Add category</h2>
        </div>
        <div class="admin-panel__body" style="padding: 20px;">
          <form method="post" action="store-categories.php" enctype="multipart/form-data">
            <input type="hidden" name="cat_action" value="add" />
            <div class="admin-form-row admin-form-row--split">
              <div>
                <label for="a-slug">URL slug</label>
                <input id="a-slug" name="slug" type="text" class="admin-input admin-input--wide" required maxlength="64" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="e.g. national-teams" />
              </div>
              <div>
                <label for="a-sort">Sort order</label>
                <input id="a-sort" name="sort_order" type="number" class="admin-input admin-input--qty" min="0" value="10" />
              </div>
            </div>
            <div class="admin-form-row">
              <label for="a-name">Display name</label>
              <input id="a-name" name="name" type="text" class="admin-input admin-input--wide" required maxlength="120" />
            </div>
            <div class="admin-form-row">
              <label for="a-desc">Description</label>
              <textarea id="a-desc" name="description" class="admin-input admin-input--wide admin-textarea" rows="2" maxlength="500"></textarea>
            </div>
            <div class="admin-form-row">
              <label for="a-ban">Banner image</label>
              <input id="a-ban" type="file" name="banner_file" accept="image/jpeg,image/png,image/webp" class="admin-file-input" />
              <p class="admin-hint-inline">Optional — defaults to a stock banner if omitted (legacy).</p>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Add category</button>
          </form>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__head">
          <h2 class="admin-panel__title">All categories</h2>
        </div>
        <div class="admin-panel__body">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Name</th>
                  <th>Slug</th>
                  <th>Banner</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($all as $c) {
                    $cid = (int) $c['id'];
                    $slug = (string) $c['slug'];
                    $prot = in_array($slug, $protected, true);
                    ?>
                <tr>
                  <td class="admin-mono"><?= (int) $c['sort_order'] ?></td>
                  <td><strong><?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td class="admin-mono"><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></td>
                  <td><img src="<?= htmlspecialchars('../' . $c['banner_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="admin-cat-thumb" /></td>
                  <td>
                    <a href="store-categories.php?edit=<?= $cid ?>">Edit</a>
                    ·
                    <a href="category-products.php?id=<?= $cid ?>">Products</a>
                    <?php if (!$prot) { ?>
                    ·
                    <form method="post" action="store-categories.php" class="admin-inline-form" onsubmit="return confirm('Delete this category? Products stay in the shop; only section links are removed.');">
                      <input type="hidden" name="cat_action" value="delete" />
                      <input type="hidden" name="category_id" value="<?= $cid ?>" />
                      <button type="submit" class="admin-btn admin-btn--sm admin-btn--danger">Delete</button>
                    </form>
                    <?php } ?>
                  </td>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

<?php
admin_layout_end();
