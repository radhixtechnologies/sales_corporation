<?php
/**
 * Reusable Inner Page Banner
 * Expects $bannerTitle, optional $bannerSubtitle, optional $breadcrumbs array
 */
?>
<section class="page-banner">
  <div class="container">
    <h1 class="fw-bold mb-2"><?= e($bannerTitle ?? '') ?></h1>
    <?php if (!empty($bannerSubtitle)): ?>
      <p class="mb-3 opacity-75"><?= e($bannerSubtitle) ?></p>
    <?php endif; ?>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 small">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/">Home</a></li>
        <?php if (!empty($breadcrumbs)): ?>
          <?php foreach ($breadcrumbs as $bc): ?>
            <?php if (!empty($bc['url'])): ?>
              <li class="breadcrumb-item"><a href="<?= e($bc['url']) ?>"><?= e($bc['label']) ?></a></li>
            <?php else: ?>
              <li class="breadcrumb-item active" aria-current="page"><?= e($bc['label']) ?></li>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <li class="breadcrumb-item active" aria-current="page"><?= e($bannerTitle ?? '') ?></li>
        <?php endif; ?>
      </ol>
    </nav>
  </div>
</section>
