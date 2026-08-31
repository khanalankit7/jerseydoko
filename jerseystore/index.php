<?php

declare(strict_types=1);

$pageTitle = 'Jersey Doko';
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/storefront_settings.php';

$homeContent = storefront_fetch_homepage($pdo);

$nav_categories = fetch_categories($pdo);
$categories = $nav_categories;

require_once __DIR__ . '/includes/header.php';
?>

  <div class="welcome-section" role="region" aria-label="Welcome message and about us description">
    <h1><?= htmlspecialchars($homeContent['welcome_title'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p><?= nl2br(htmlspecialchars($homeContent['welcome_text'], ENT_QUOTES, 'UTF-8'), false) ?></p>
  </div>

  <div class="fixed-banner" role="img" aria-label="Store banner" style="background-image: url('<?= htmlspecialchars($homeContent['fixed_banner_image'], ENT_QUOTES, 'UTF-8') ?>');"></div>

  <header>
    <img class="header-feature" src="<?= htmlspecialchars($homeContent['hero_image'], ENT_QUOTES, 'UTF-8') ?>" alt="Featured Jersey" />
  </header>

<?php foreach ($categories as $cat) {
    $cid = (int) $cat['id'];
    $slug = (string) $cat['slug'];
    if ($slug === 'trending') {
        $products = fetch_trending_products_by_orders($pdo, 12);
    } else {
        $products = fetch_products_for_category($pdo, $cid);
    }
    if ($products === []) {
        continue;
    }
    $productIdsForGallery = array_map(static fn ($row): int => (int) $row['id'], $products);
    $galleryMap = fetch_product_images_bulk($pdo, $productIdsForGallery);
    ?>
  <section id="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>">
    <div class="category-banner">
      <img src="<?= htmlspecialchars((string) $cat['banner_image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?> banner" />
    </div>
    <div class="category-header">
      <h2><?= htmlspecialchars(category_heading_prefix($slug) . (string) $cat['name'], ENT_QUOTES, 'UTF-8') ?></h2>
      <p><?= htmlspecialchars((string) ($cat['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="grid-banner">
    <?php foreach ($products as $p) {
        $pid = (int) $p['id'];
        $stock = (int) $p['stock_qty'];
        $soldOut = $stock < 1;
        $title = (string) $p['name'];
        $desc = (string) ($p['description'] ?? '');
        $img = (string) $p['image'];
        $galleryUrls = $galleryMap[$pid] ?? [];
        if ($galleryUrls === []) {
            $galleryUrls = [$img];
        }
        $galleryJson = json_encode($galleryUrls);
        $galleryAttr = $galleryJson !== false ? htmlspecialchars($galleryJson, ENT_QUOTES, 'UTF-8') : htmlspecialchars(json_encode([$img]), ENT_QUOTES, 'UTF-8');
        ?>
      <div>
        <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" />
        <?php if ($soldOut) { ?>
        <div class="sold-out" aria-hidden="true">SOLD OUT</div>
        <?php } ?>
        <span class="product-price"><?= htmlspecialchars(format_npr((float) $p['price']), ENT_QUOTES, 'UTF-8') ?></span>
        <span class="product-meta"><?php
            if ($slug === 'trending') {
                $oq = (int) ($p['order_qty'] ?? 0);
                echo $oq > 0
                    ? htmlspecialchars((string) $oq . ' sold (all orders)', ENT_QUOTES, 'UTF-8')
                    : 'No orders yet — order today to push this kit up the list!';
            } else {
                echo $soldOut ? 'Out of stock' : htmlspecialchars((string) $stock . ' in stock', ENT_QUOTES, 'UTF-8');
            }
        ?></span>
        <form class="inline-form" method="post" action="cart.php" aria-label="Add <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> to cart">
          <input type="hidden" name="action" value="add" />
          <input type="hidden" name="product_id" value="<?= $pid ?>" />
          <input type="hidden" name="qty" value="1" />
          <input type="hidden" name="return" value="index.php#<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" />
          <button type="submit" class="buy-button"<?= $soldOut ? ' disabled' : '' ?>><?= $soldOut ? 'Unavailable' : 'Add to Cart' ?></button>
        </form>
        <button
          type="button"
          class="view-details-button"
          data-title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
          data-desc="<?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?>"
          data-img="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
          data-gallery="<?= $galleryAttr ?>"
          aria-haspopup="dialog"
          aria-controls="detailsModal"
        >View Details</button>
      </div>
    <?php } ?>
    </div>
  </section>
<?php } ?>

  <div id="detailsModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle" aria-describedby="modalDesc">
    <div class="modal-content">
      <button type="button" class="close-btn" aria-label="Close Details Modal">&times;</button>
      <div class="modal-gallery-main">
        <button type="button" id="modalPrev" class="modal-gallery-btn modal-gallery-btn--prev" aria-label="Previous photo" hidden>&lsaquo;</button>
        <img src="" alt="" id="modalImg" />
        <button type="button" id="modalNext" class="modal-gallery-btn modal-gallery-btn--next" aria-label="Next photo" hidden>&rsaquo;</button>
      </div>
      <p id="modalGalleryCount" class="modal-gallery-count" hidden></p>
      <h3 id="modalTitle">Jersey Title</h3>
      <p id="modalDesc">Jersey details will appear here...</p>
    </div>
  </div>

  <button type="button" id="scrollTopBtn" aria-label="Scroll to Top">&#8679;</button>

  <section id="contact" class="contact-section">
    <h2>📞 Contact Us</h2>
    <p class="lead">
      Have questions or want to place an order?
      Reach out to us through our social media platforms below 👇
    </p>
    <div class="contact-links">
      <a href="https://www.facebook.com/ankitkhanal007" target="_blank" rel="noopener noreferrer">Facebook</a>
      <a href="https://www.instagram.com/ankit_5_1_2/" target="_blank" rel="noopener noreferrer">Instagram</a>
      <a href="https://www.tiktok.com/@ankit_editz07" target="_blank" rel="noopener noreferrer">TikTok</a>
      <a href="https://wa.me/9779703030297" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    </div>
    <p class="address">
      📍 Located near <strong>Ratnanagar 2, Tandi, Chitwan</strong>
    </p>
  </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
