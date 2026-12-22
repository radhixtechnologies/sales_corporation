<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$clients = $pdo->query('SELECT * FROM clients WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$metaTitle = 'Our Trusted Clients | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Our Trusted Clients';
$bannerSubtitle = 'Developers, contractors, and industrial enterprises we proudly serve';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($clients as $cl): ?>
        <div class="col-6 col-md-4 col-lg-3">
          <div class="hover-card p-4 text-center d-flex flex-column align-items-center justify-content-center">
            <img src="<?= e(mediaUrl($cl['logo'])) ?>" alt="<?= imgAlt($cl['logo_alt'], $cl['name']) ?>" class="img-fluid mb-3" style="max-height:85px;object-fit:contain;" loading="lazy">
            <h6 class="fw-bold mb-0"><?= e($cl['name']) ?></h6>
            <?php if (!empty($cl['website_url'])): ?>
              <a href="<?= e($cl['website_url']) ?>" target="_blank" rel="noopener" class="small text-primary mt-1">Visit Website</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
