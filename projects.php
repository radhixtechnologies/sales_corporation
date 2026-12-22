<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$projects = $pdo->query('SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();

$metaTitle = 'Our Projects | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Our Projects';
$bannerSubtitle = 'Selected commercial, residential, and industrial supply case studies';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($projects as $proj): ?>
        <div class="col-md-6 col-lg-4">
          <div class="hover-card d-flex flex-column">
            <div class="card-img-wrap">
              <img src="<?= e(mediaUrl($proj['image'])) ?>" alt="<?= imgAlt($proj['image_alt'], $proj['title']) ?>" class="card-img-top w-100" loading="lazy">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="small text-muted mb-1">
                <i class="bi bi-geo-alt text-warning me-1"></i><?= e($proj['location']) ?>
                <?php if (!empty($proj['completion_date'])): ?> &middot; <?= e($proj['completion_date']) ?><?php endif; ?>
              </div>
              <h5 class="fw-bold mb-2"><?= e($proj['title']) ?></h5>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($proj['short_description']) ?></p>
              <a href="<?= e(siteUrl('project/' . urlencode($proj['slug']))) ?>" class="btn btn-sm btn-outline-primary align-self-start">View Details</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
