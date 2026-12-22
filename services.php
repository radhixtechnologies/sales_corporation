<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$categories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM sub_categories sc WHERE sc.category_id = c.id AND sc.is_active = 1) AS item_count FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order ASC, c.id ASC')->fetchAll();

$settings = getSiteSettings();
$metaTitle = 'All Products & Services | ' . ($settings['company_name'] ?? APP_NAME);
$metaDescription = 'Explore all construction chemical categories including Concrete Admixture, Waterproofing, Repair and Protection, Structure Strengthening, Industrial Flooring, Roofing, Sealing and Bonding, and Grouting.';
$bannerTitle = 'All Products & Services';
$bannerSubtitle = 'Browse our 10 specialized construction chemical and engineering material categories';
$breadcrumbs = [
    ['label' => 'Services', 'url' => ''],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($categories as $cat): ?>
        <div class="col-md-6 col-lg-4">
          <div class="hover-card d-flex flex-column">
            <div class="card-img-wrap">
              <img src="<?= e(mediaUrl($cat['image'])) ?>" alt="<?= imgAlt($cat['image_alt'], $cat['name']) ?>" class="card-img-top w-100" loading="lazy">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="small text-primary fw-semibold mb-1"><?= (int) $cat['item_count'] ?> Products &amp; Solutions</div>
              <h5 class="fw-bold text-dark mb-2"><?= e($cat['name']) ?></h5>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($cat['description']) ?></p>
              <a href="<?= e(siteUrl('services/' . urlencode($cat['slug']))) ?>" class="btn btn-outline-primary btn-sm align-self-start fw-semibold">
                Explore <?= e($cat['name']) ?> <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
