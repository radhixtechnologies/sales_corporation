<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$tieups = $pdo->query('SELECT * FROM company_tieups WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$metaTitle = 'Companies Tie Up | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Companies Tie Up';
$bannerSubtitle = 'Authorized brand partnerships and technical manufacturing alliances';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($tieups as $tu): ?>
        <div class="col-md-6 col-lg-3">
          <div class="hover-card p-4 text-center d-flex flex-column">
            <div class="mb-3 d-flex align-items-center justify-content-center" style="height:95px;">
              <img src="<?= e(mediaUrl($tu['logo'])) ?>" alt="<?= imgAlt($tu['logo_alt'], $tu['name']) ?>" class="img-fluid" style="max-height:85px;object-fit:contain;" loading="lazy">
            </div>
            <h6 class="fw-bold mb-2"><?= e($tu['name']) ?></h6>
            <?php if (!empty($tu['description'])): ?>
              <p class="text-muted small flex-grow-1 mb-2"><?= e($tu['description']) ?></p>
            <?php endif; ?>
            <?php if (!empty($tu['website_url'])): ?>
              <a href="<?= e($tu['website_url']) ?>" target="_blank" rel="noopener" class="small fw-semibold">Official Website <i class="bi bi-box-arrow-up-right ms-1"></i></a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
