<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
$pdo = getDB();
$stmt = $pdo->prepare('SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, sc.name AS subcat_name, sc.slug AS subcat_slug FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id WHERE p.slug = :s AND p.is_active = 1 LIMIT 1');
$stmt->execute([':s' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section-pad text-center"><h1>Product Not Found</h1><a href="' . e(siteUrl('products')) . '" class="btn btn-primary mt-3">Back to Products</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$metaTitle = $product['meta_title'] ?: $product['name'];
$metaDescription = $product['meta_description'] ?: $product['short_description'];
$bannerTitle = $product['name'];
$breadcrumbs = [
    ['label' => 'Products & Services', 'url' => siteUrl('products')],
    ['label' => $product['cat_name'], 'url' => siteUrl('products?category=' . urlencode($product['cat_slug']))],
    ['label' => $product['name'], 'url' => ''],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm overflow-hidden">
          <img src="<?= e(mediaUrl($product['image'])) ?>" alt="<?= imgAlt($product['image_alt'], $product['name']) ?>" class="img-fluid w-100" loading="lazy">
        </div>
      </div>
      <div class="col-lg-7">
        <span class="badge bg-primary-subtle text-primary mb-2"><?= e($product['cat_name']) ?><?= $product['subcat_name'] ? ' &rsaquo; ' . e($product['subcat_name']) : '' ?></span>
        <h2 class="fw-bold text-dark mb-3"><?= e($product['name']) ?></h2>
        <p class="lead text-muted mb-4"><?= e($product['short_description']) ?></p>

        <div class="d-flex flex-wrap gap-3 mb-4">
          <button type="button" class="btn btn-quote btn-lg px-4" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="<?= e($product['name']) ?>" data-quote-product-id="<?= (int) $product['id'] ?>">
            <i class="bi bi-envelope-check me-2"></i>Enquire Now / Get Quote
          </button>
          <a href="<?= e(siteUrl('contact-us')) ?>" class="btn btn-outline-primary btn-lg px-4">Contact Sales Team</a>
        </div>

        <div class="mb-4 lh-lg">
          <h5 class="fw-bold border-bottom pb-2 mb-3">Product Overview</h5>
          <?= $product['description'] ?>
        </div>

        <?php if (!empty($product['specifications'])): ?>
          <div>
            <h5 class="fw-bold border-bottom pb-2 mb-3">Technical Specifications</h5>
            <?= $product['specifications'] ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
