<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$blogs = $pdo->query('SELECT * FROM blogs WHERE is_active = 1 ORDER BY published_date DESC, sort_order ASC')->fetchAll();

$metaTitle = 'Blogs & Insights | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Blogs & Technical Insights';
$bannerSubtitle = 'Practical guides on waterproofing, concrete admixtures, and structural protection';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($blogs as $b): ?>
        <div class="col-md-6 col-lg-4">
          <div class="hover-card d-flex flex-column">
            <div class="card-img-wrap">
              <img src="<?= e(mediaUrl($b['image'])) ?>" alt="<?= imgAlt($b['image_alt'], $b['title']) ?>" class="card-img-top w-100" loading="lazy">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="small text-muted mb-2"><i class="bi bi-calendar3 me-1"></i><?= e(formatDate($b['published_date'])) ?> &middot; <?= e($b['author']) ?></div>
              <h5 class="fw-bold mb-2"><?= e($b['title']) ?></h5>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($b['short_excerpt']) ?></p>
              <a href="<?= e(siteUrl('blog/' . urlencode($b['slug']))) ?>" class="btn btn-sm btn-outline-primary align-self-start">Read Full Article</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
