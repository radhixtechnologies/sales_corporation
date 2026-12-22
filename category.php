<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
$pdo = getDB();
$stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = :s AND is_active = 1 LIMIT 1');
$stmt->execute([':s' => $slug]);
$category = $stmt->fetch();

if (!$category) {
    http_response_code(404);
    $metaTitle = 'Category Not Found | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
    $metaDescription = 'The requested service category could not be found.';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section-pad text-center"><h1>404 - Category Not Found</h1><p class="text-muted">The requested service category does not exist.</p><a href="' . e(siteUrl('services')) . '" class="btn btn-primary mt-2">View All Services</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$scStmt = $pdo->prepare('SELECT * FROM sub_categories WHERE category_id = :cid AND is_active = 1 ORDER BY sort_order ASC, id ASC');
$scStmt->execute([':cid' => $category['id']]);
$subCategories = $scStmt->fetchAll();

$metaTitle = $category['meta_title'] ?: ($category['name'] . ' | ' . (getSiteSettings()['company_name'] ?? APP_NAME));
$metaDescription = $category['meta_description'] ?: ($category['description'] ?? '');
$bannerTitle = $category['name'];
$bannerSubtitle = $category['description'] ?? '';
$breadcrumbs = [
    ['label' => 'Services', 'url' => siteUrl('services')],
    ['label' => $category['name'], 'url' => ''],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <?php if (!empty($category['content'])): ?>
      <div class="card border-0 shadow-sm mb-5 overflow-hidden">
        <div class="row g-0 align-items-center">
          <?php if (!empty($category['image'])): ?>
            <div class="col-lg-4">
              <img src="<?= e(mediaUrl($category['image'])) ?>" alt="<?= imgAlt($category['image_alt'], $category['name']) ?>" class="w-100 h-100 object-fit-cover" style="min-height:220px;" loading="lazy">
            </div>
            <div class="col-lg-8 p-4 p-lg-5">
          <?php else: ?>
            <div class="col-12 p-4 p-lg-5">
          <?php endif; ?>
              <h2 class="fw-bold text-primary mb-3"><?= e($category['name']) ?></h2>
              <div class="text-secondary lh-lg mb-0"><?= $category['content'] ?></div>
            </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-bold text-dark mb-0">Products in <?= e($category['name']) ?> (<?= count($subCategories) ?>)</h3>
      <a href="<?= e(siteUrl('services')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> All Categories</a>
    </div>

    <div class="row g-4">
      <?php if (empty($subCategories)): ?>
        <div class="col-12"><div class="alert alert-info">No items added under this category yet.</div></div>
      <?php else: ?>
        <?php foreach ($subCategories as $sc): ?>
          <div class="col-sm-6 col-lg-4 col-xl-3">
            <div class="hover-card d-flex flex-column">
              <div class="card-img-wrap">
                <img src="<?= e(mediaUrl($sc['image'])) ?>" alt="<?= imgAlt($sc['image_alt'], $sc['name']) ?>" class="card-img-top w-100" loading="lazy">
              </div>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <h6 class="fw-bold text-dark mb-2"><?= e($sc['name']) ?></h6>
                <p class="text-muted small flex-grow-1 mb-3"><?= e($sc['description']) ?></p>
                <div class="d-flex gap-2">
                  <a href="<?= e(siteUrl('services/' . urlencode($category['slug']) . '/' . urlencode($sc['slug']))) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">View Details</a>
                  <button type="button" class="btn btn-sm btn-quote" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="<?= e($sc['name'] . ' (' . $category['name'] . ')') ?>">Quote</button>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
