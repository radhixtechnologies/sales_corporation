<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$locations = $pdo->query('SELECT * FROM locations WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$metaTitle = 'Our Locations | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Our Locations';
$bannerSubtitle = 'Warehouses, regional dispatch centers, and trade counters';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($locations as $loc): ?>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100 overflow-hidden">
            <?php if (!empty($loc['image'])): ?>
              <img src="<?= e(mediaUrl($loc['image'])) ?>" alt="<?= imgAlt($loc['image_alt'], $loc['name']) ?>" class="w-100" style="height:220px;object-fit:cover;" loading="lazy">
            <?php endif; ?>
            <div class="card-body p-4">
              <h5 class="fw-bold text-primary mb-2"><?= e($loc['name']) ?></h5>
              <?php if (!empty($loc['description'])): ?>
                <p class="small text-muted mb-3"><?= e($loc['description']) ?></p>
              <?php endif; ?>
              <ul class="list-unstyled small d-grid gap-2 mb-3">
                <li><i class="bi bi-geo-alt-fill text-warning me-2"></i><?= e($loc['address']) ?>, <?= e($loc['city']) ?>, <?= e($loc['state']) ?></li>
                <?php if (!empty($loc['phone'])): ?><li><i class="bi bi-telephone-fill text-warning me-2"></i><?= e($loc['phone']) ?></li><?php endif; ?>
                <?php if (!empty($loc['email'])): ?><li><i class="bi bi-envelope-fill text-warning me-2"></i><?= e($loc['email']) ?></li><?php endif; ?>
              </ul>
              <?php if (!empty($loc['map_embed_url'])): ?>
                <div class="ratio ratio-16x9 rounded overflow-hidden border">
                  <iframe src="<?= e($loc['map_embed_url']) ?>" title="Map for <?= e($loc['name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
