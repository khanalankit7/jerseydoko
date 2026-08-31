<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once dirname(__DIR__) . '/includes/storefront_settings.php';
require_once dirname(__DIR__) . '/includes/storefront_uploads.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

$redirect = static function (): void {
    header('Location: homepage-content.php');
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['welcome_title'] ?? ''));
    $text = trim((string) ($_POST['welcome_text'] ?? ''));
    $tlen = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
    $txtLen = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($title === '' || $tlen > 200) {
        $_SESSION['admin_flash_error'] = 'Welcome title is required (max 200 characters).';
        $redirect();
    }
    if ($txtLen > 4000) {
        $_SESSION['admin_flash_error'] = 'Welcome text is too long (max 4000 characters).';
        $redirect();
    }

    admin_set_setting($pdo, 'home_welcome_title', $title);
    admin_set_setting($pdo, 'home_welcome_text', $text);

    $keys = [
        'hero_file' => 'home_hero_image',
        'logo_file' => 'home_nav_logo_image',
        'banner_file' => 'home_fixed_banner_image',
    ];
    foreach ($keys as $fileKey => $settingKey) {
        if (empty($_FILES[$fileKey]) || ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $prev = admin_get_setting($pdo, $settingKey, '');
        $saved = storefront_save_image_upload($_FILES[$fileKey], 'homepage');
        if ($saved === null) {
            $_SESSION['admin_flash_error'] = 'Image upload failed for one of the fields. Use JPG, PNG, or WebP (max 5 MB).';
            $redirect();
        }
        admin_set_setting($pdo, $settingKey, $saved);
        if ($prev !== '' && str_starts_with($prev, 'uploads/homepage/')) {
            storefront_unlink_managed($prev);
        }
    }

    $_SESSION['admin_flash'] = 'Homepage content saved.';
    unset($_SESSION['admin_flash_error']);
    $redirect();
}

$home = storefront_fetch_homepage($pdo);
$brand = storefront_fetch_branding($pdo);

$flash = $_SESSION['admin_flash'] ?? '';
$flashErr = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash'], $_SESSION['admin_flash_error']);

admin_layout_start('Homepage content', 'home-content', 'Homepage & media');
?>

      <?php if ($flashErr !== '') { ?>
        <div class="admin-flash admin-flash--err"><?= htmlspecialchars($flashErr, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } elseif ($flash !== '') { ?>
        <div class="admin-flash admin-flash--ok"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
      <?php } ?>

      <form method="post" action="homepage-content.php" enctype="multipart/form-data" class="admin-inventory-form">
        <div class="admin-panel">
          <div class="admin-panel__head">
            <h2 class="admin-panel__title">Welcome block</h2>
          </div>
          <div class="admin-panel__body" style="padding: 20px;">
            <div class="admin-form-row">
              <label for="welcome_title">Title</label>
              <input id="welcome_title" name="welcome_title" type="text" class="admin-input admin-input--wide" required maxlength="200" value="<?= htmlspecialchars($home['welcome_title'], ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="admin-form-row">
              <label for="welcome_text">Intro text</label>
              <textarea id="welcome_text" name="welcome_text" class="admin-input admin-input--wide admin-textarea" rows="6" maxlength="4000"><?= htmlspecialchars($home['welcome_text'], ENT_QUOTES, 'UTF-8') ?></textarea>
              <p class="admin-hint-inline">Line breaks are preserved on the storefront.</p>
            </div>
          </div>
        </div>

        <div class="admin-panel">
          <div class="admin-panel__head">
            <h2 class="admin-panel__title">Images</h2>
          </div>
          <div class="admin-panel__body" style="padding: 20px;">
            <p class="admin-hint-inline" style="margin-top: 0;">Upload new files to replace. Leave empty to keep the current image.</p>

            <div class="admin-form-row admin-media-row">
              <div>
                <label>Nav logo (header)</label>
                <div class="admin-media-preview"><img src="<?= htmlspecialchars('../' . $brand['nav_logo'], ENT_QUOTES, 'UTF-8') ?>" alt="" /></div>
                <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="admin-file-input" />
              </div>
              <div>
                <label>Hero circle (below banner)</label>
                <div class="admin-media-preview"><img src="<?= htmlspecialchars('../' . $home['hero_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" /></div>
                <input type="file" name="hero_file" accept="image/jpeg,image/png,image/webp" class="admin-file-input" />
              </div>
              <div>
                <label>Wide middle banner</label>
                <div class="admin-media-preview admin-media-preview--wide"><img src="<?= htmlspecialchars('../' . $home['fixed_banner_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" /></div>
                <input type="file" name="banner_file" accept="image/jpeg,image/png,image/webp" class="admin-file-input" />
              </div>
            </div>
          </div>
        </div>

        <button type="submit" class="admin-btn admin-btn--primary" style="margin-bottom: 28px;">Save homepage</button>
      </form>

<?php
admin_layout_end();
