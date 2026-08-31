<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/queries.php';
require_once __DIR__ . '/includes/layout.php';

admin_require_login();

admin_layout_start('Customize store', 'customize', 'Customize storefront');
?>

      <p class="admin-lead-block" style="margin-bottom: 28px;">
        Tune how the public site looks — welcome copy, hero images, category banners, and which products appear in curated sections.
      </p>

      <div class="admin-customize-grid">
        <a href="homepage-content.php" class="admin-customize-card">
          <span class="admin-customize-card__icon" aria-hidden="true">🏠</span>
          <h2 class="admin-customize-card__title">Homepage &amp; media</h2>
          <p class="admin-customize-card__desc">Welcome title and text, logo, hero image, and the wide banner strip.</p>
          <span class="admin-customize-card__action">Open</span>
        </a>
        <a href="store-categories.php" class="admin-customize-card">
          <span class="admin-customize-card__icon" aria-hidden="true">📂</span>
          <h2 class="admin-customize-card__title">Categories &amp; banners</h2>
          <p class="admin-customize-card__desc">Add or edit categories, section banners, sort order, and assign jerseys to each category.</p>
          <span class="admin-customize-card__action">Open</span>
        </a>
        <a href="manage-sections.php" class="admin-customize-card">
          <span class="admin-customize-card__icon" aria-hidden="true">✨</span>
          <h2 class="admin-customize-card__title">Featured placements</h2>
          <p class="admin-customize-card__desc">Best selling, retro, and in-stock highlights on the homepage (trending stays automatic).</p>
          <span class="admin-customize-card__action">Open</span>
        </a>
      </div>

<?php
admin_layout_end();
