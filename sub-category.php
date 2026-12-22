<?php
require_once __DIR__ . '/includes/functions.php';

$catSlug = trim($_GET['category'] ?? '');
$subSlug = trim($_GET['slug'] ?? '');
$pdo = getDB();

$stmt = $pdo->prepare('SELECT sc.*, c.id AS cat_id, c.name AS cat_name, c.slug AS cat_slug
    FROM sub_categories sc
    INNER JOIN categories c ON c.id = sc.category_id
    WHERE c.slug = :cs AND sc.slug = :ss AND c.is_active = 1 AND sc.is_active = 1
    LIMIT 1');
$stmt->execute([':cs' => $catSlug, ':ss' => $subSlug]);
$subCatItem = $stmt->fetch();

if (!$subCatItem) {
    http_response_code(404);
    $metaTitle = 'Service Item Not Found | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
    $metaDescription = 'The requested product or service item could not be found.';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section-pad text-center"><h1>404 - Item Not Found</h1><p class="text-muted">The requested product or service does not exist.</p><a href="' . e(siteUrl('services')) . '" class="btn btn-primary mt-2">Browse All Services</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$relStmt = $pdo->prepare('SELECT name, slug, image, image_alt, description FROM sub_categories WHERE category_id = :cid AND id != :id AND is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 4');
$relStmt->execute([':cid' => $subCatItem['cat_id'], ':id' => $subCatItem['id']]);
$related = $relStmt->fetchAll();

$metaTitle = $subCatItem['meta_title'] ?: ($subCatItem['name'] . ' | ' . $subCatItem['cat_name']);
$metaDescription = $subCatItem['meta_description'] ?: ($subCatItem['description'] ?? '');
$bannerTitle = $subCatItem['name'];
$bannerSubtitle = $subCatItem['cat_name'];
$breadcrumbs = [
    ['label' => 'Services', 'url' => siteUrl('services')],
    ['label' => $subCatItem['cat_name'], 'url' => siteUrl('services/' . urlencode($subCatItem['cat_slug']))],
    ['label' => $subCatItem['name'], 'url' => ''],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <!-- Top Product Hero Row -->
    <div class="row g-5 align-items-start mb-5">
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm overflow-hidden">
          <img src="<?= e(mediaUrl($subCatItem['image'])) ?>" alt="<?= imgAlt($subCatItem['image_alt'], $subCatItem['name']) ?>" class="img-fluid w-100" loading="lazy">
        </div>
      </div>

      <div class="col-lg-7">
        <span class="badge bg-primary-subtle text-primary mb-2"><?= e($subCatItem['cat_name']) ?></span>
        <h2 class="fw-bold text-dark mb-2"><?= e($subCatItem['name']) ?></h2>
        <?php if (!empty($subCatItem['description'])): ?>
          <p class="lead text-muted mb-3"><?= e($subCatItem['description']) ?></p>
        <?php endif; ?>

        <?php if (!empty($subCatItem['content'])): ?>
          <div class="text-secondary lh-lg mb-4"><?= $subCatItem['content'] ?></div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-3 pt-2 border-top">
          <button type="button" class="btn btn-quote btn-lg px-4" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="<?= e($subCatItem['name'] . ' (' . $subCatItem['cat_name'] . ')') ?>">
            <i class="bi bi-chat-square-quote me-2"></i>Get Quote
          </button>
          <?php if (!empty($subCatItem['pdf_datasheet'])): ?>
            <a href="<?= e(mediaUrl($subCatItem['pdf_datasheet'])) ?>" target="_blank" download class="btn btn-outline-danger btn-lg px-4">
              <i class="bi bi-download me-2"></i>Download Product Data Sheet
            </a>
          <?php else: ?>
            <a href="#documentsSection" class="btn btn-outline-secondary btn-lg px-4">
              <i class="bi bi-file-earmark-text me-2"></i>Documents
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Section Navigation Bar (Overview | Product Details | Application | Documents) -->
    <ul class="nav nav-pills border-bottom pb-3 mb-4 gap-2">
      <li class="nav-item"><a class="nav-link active fw-semibold" href="#overviewSection">Overview</a></li>
      <li class="nav-item"><a class="nav-link fw-semibold" href="#detailsSection">Product Details</a></li>
      <li class="nav-item"><a class="nav-link fw-semibold" href="#applicationSection">Application</a></li>
      <li class="nav-item"><a class="nav-link fw-semibold" href="#documentsSection">Documents</a></li>
    </ul>

    <!-- 1. Overview: Usage & Advantages + Packaging & Colour -->
    <div id="overviewSection" class="mb-5">
      <div class="row g-4 mb-4">
        <div class="col-md-6">
          <h4 class="fw-bold text-primary border-bottom border-2 pb-2 mb-3">Usage</h4>
          <div class="text-secondary lh-lg"><?= !empty($subCatItem['uses']) ? $subCatItem['uses'] : '<p>Recommended for construction applications under ' . e($subCatItem['cat_name']) . '.</p>' ?></div>
        </div>
        <div class="col-md-6">
          <h4 class="fw-bold text-primary border-bottom border-2 pb-2 mb-3">Advantages</h4>
          <div class="text-secondary lh-lg"><?= !empty($subCatItem['features']) ? $subCatItem['features'] : '<p>High performance and reliable site application.</p>' ?></div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-md-6">
          <h5 class="fw-bold text-dark border-bottom pb-2 mb-2">Packaging</h5>
          <p class="fw-semibold text-secondary mb-0"><?= e(!empty($subCatItem['packaging']) ? $subCatItem['packaging'] : 'Standard Manufacturer Packs (Contact for Bulk Sizes)') ?></p>
        </div>
        <div class="col-md-6">
          <h5 class="fw-bold text-dark border-bottom pb-2 mb-2">Colour</h5>
          <p class="fw-semibold text-secondary mb-0"><?= e(!empty($subCatItem['colour']) ? $subCatItem['colour'] : 'Standard Industrial Grade') ?></p>
        </div>
      </div>
    </div>

    <!-- 2. Product Details Accordion -->
    <div id="detailsSection" class="mb-5">
      <h3 class="fw-bold text-dark text-center mb-4">Product Details</h3>
      <div class="accordion shadow-sm" id="productDetailsAcc">
        <div class="accordion-item">
          <h2 class="accordion-header">
            <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseProdInfo" aria-expanded="true">
              Product Information &amp; Approvals
            </button>
          </h2>
          <div id="collapseProdInfo" class="accordion-collapse collapse show" data-bs-parent="#productDetailsAcc">
            <div class="accordion-body text-secondary lh-lg">
              <?= !empty($subCatItem['product_details']) ? $subCatItem['product_details'] : '<p>Genuine manufacturer-supplied material. Contact Davinder Sales Corporation for official test certificates and technical data sheets.</p>' ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Application Accordion -->
    <div id="applicationSection" class="mb-5">
      <h3 class="fw-bold text-dark text-center mb-4">Application</h3>
      <div class="accordion shadow-sm" id="applicationAcc">
        <div class="accordion-item">
          <h2 class="accordion-header">
            <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAppInfo" aria-expanded="true">
              Application Information &amp; Mixing / Dispensing
            </button>
          </h2>
          <div id="collapseAppInfo" class="accordion-collapse collapse show" data-bs-parent="#applicationAcc">
            <div class="accordion-body text-secondary lh-lg">
              <?= !empty($subCatItem['application_info']) ? $subCatItem['application_info'] : '<p>Prepare a clean, sound substrate and mix/apply as per manufacturer datasheet instructions.</p>' ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. Documents Section -->
    <div id="documentsSection" class="card border-0 bg-light p-4 mb-5">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="fw-bold text-dark mb-1"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>Documents</h4>
          <p class="text-muted small mb-0"><?= e($subCatItem['name']) ?> &mdash; Product Data Sheet &amp; Technical Enquiry</p>
        </div>
        <?php if (!empty($subCatItem['pdf_datasheet'])): ?>
          <a href="<?= e(mediaUrl($subCatItem['pdf_datasheet'])) ?>" target="_blank" download class="btn btn-danger">
            <i class="bi bi-download me-1"></i> Download PDF Datasheet
          </a>
        <?php else: ?>
          <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="TDS / Datasheet Request for <?= e($subCatItem['name']) ?>">
            <i class="bi bi-envelope me-1"></i> Request PDF Datasheet
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Related Items -->
    <?php if (!empty($related)): ?>
      <div class="mt-5 pt-4 border-top">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h4 class="fw-bold text-primary mb-0">Related in <?= e($subCatItem['cat_name']) ?></h4>
          <a href="<?= e(siteUrl('services/' . urlencode($subCatItem['cat_slug']))) ?>" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="row g-4">
          <?php foreach ($related as $rel): ?>
            <div class="col-sm-6 col-lg-3">
              <div class="hover-card d-flex flex-column">
                <div class="card-img-wrap">
                  <img src="<?= e(mediaUrl($rel['image'])) ?>" alt="<?= imgAlt($rel['image_alt'], $rel['name']) ?>" class="card-img-top w-100" loading="lazy">
                </div>
                <div class="p-3 d-flex flex-column flex-grow-1">
                  <h6 class="fw-bold mb-2"><?= e($rel['name']) ?></h6>
                  <p class="text-muted small flex-grow-1 mb-3"><?= e($rel['description']) ?></p>
                  <a href="<?= e(siteUrl('services/' . urlencode($subCatItem['cat_slug']) . '/' . urlencode($rel['slug']))) ?>" class="btn btn-sm btn-outline-primary align-self-start">View Details</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
