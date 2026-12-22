<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$catSlug = trim($_GET['category'] ?? '');
$subSlug = trim($_GET['subcategory'] ?? '');

$categories = $pdo->query('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$activeCat = null;
$activeSub = null;
$subCategories = [];

if ($catSlug !== '') {
    $st = $pdo->prepare('SELECT * FROM categories WHERE slug = :s AND is_active = 1 LIMIT 1');
    $st->execute([':s' => $catSlug]);
    $activeCat = $st->fetch();
}

if ($activeCat) {
    $scSt = $pdo->prepare('SELECT * FROM sub_categories WHERE category_id = :cid AND is_active = 1 ORDER BY sort_order ASC, id ASC');
    $scSt->execute([':cid' => $activeCat['id']]);
    $subCategories = $scSt->fetchAll();
}

if ($subSlug !== '') {
    $st = $pdo->prepare('SELECT * FROM sub_categories WHERE slug = :s AND is_active = 1 LIMIT 1');
    $st->execute([':s' => $subSlug]);
    $activeSub = $st->fetch();
}

$sql = 'SELECT p.*, c.name AS cat_name, sc.name AS subcat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id WHERE p.is_active = 1';
$params = [];
if ($activeCat) {
    $sql .= ' AND p.category_id = :cid';
    $params[':cid'] = $activeCat['id'];
}
if ($activeSub) {
    $sql .= ' AND p.sub_category_id = :scid';
    $params[':scid'] = $activeSub['id'];
}
$sql .= ' ORDER BY p.sort_order ASC, p.id DESC';
$prodStmt = $pdo->prepare($sql);
$prodStmt->execute($params);
$products = $prodStmt->fetchAll();

$metaTitle = ($activeSub['meta_title'] ?? $activeCat['meta_title'] ?? '') ?: 'Products & Services | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$metaDescription = ($activeSub['meta_description'] ?? $activeCat['meta_description'] ?? '');
$bannerTitle = $activeSub ? $activeSub['name'] : ($activeCat ? $activeCat['name'] : 'Products & Services');
$bannerSubtitle = $activeSub ? ($activeSub['description'] ?? '') : ($activeCat ? ($activeCat['description'] ?? '') : 'Browse our complete portfolio of construction chemicals & industrial supplies');

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-3">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-primary text-white fw-bold">Categories</div>
          <div class="list-group list-group-flush">
            <a href="<?= e(siteUrl('products')) ?>" class="list-group-item list-group-item-action <?= !$activeCat ? 'active' : '' ?>">All Products &amp; Services</a>
            <?php foreach ($categories as $c): ?>
              <a href="<?= e(siteUrl('products?category=' . urlencode($c['slug']))) ?>" class="list-group-item list-group-item-action <?= ($activeCat && (int)$activeCat['id'] === (int)$c['id']) ? 'active' : '' ?>">
                <?= e($c['name']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (!empty($subCategories)): ?>
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-light fw-bold">Sub Categories</div>
            <div class="list-group list-group-flush">
              <?php foreach ($subCategories as $sc): ?>
                <a href="<?= e(siteUrl('products?category=' . urlencode($activeCat['slug']) . '&subcategory=' . urlencode($sc['slug']))) ?>" class="list-group-item list-group-item-action <?= ($activeSub && (int)$activeSub['id'] === (int)$sc['id']) ? 'active' : '' ?>">
                  <?= e($sc['name']) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-lg-9">
        <div class="row g-4">
          <?php if (empty($products)): ?>
            <div class="col-12"><div class="alert alert-info">No products found in this category.</div></div>
          <?php else: ?>
            <?php foreach ($products as $pr): ?>
              <div class="col-md-6 col-xl-4">
                <div class="hover-card d-flex flex-column">
                  <div class="card-img-wrap">
                    <img src="<?= e(mediaUrl($pr['image'])) ?>" alt="<?= imgAlt($pr['image_alt'], $pr['name']) ?>" class="card-img-top w-100" loading="lazy">
                  </div>
                  <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="small text-primary fw-semibold mb-1"><?= e($pr['cat_name']) ?></div>
                    <h6 class="fw-bold mb-2"><?= e($pr['name']) ?></h6>
                    <p class="text-muted small flex-grow-1 mb-3"><?= e($pr['short_description']) ?></p>
                    <div class="d-flex gap-2">
                      <a href="<?= e(siteUrl('product/' . urlencode($pr['slug']))) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">Details</a>
                      <button type="button" class="btn btn-sm btn-quote" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="<?= e($pr['name']) ?>" data-quote-product-id="<?= (int) $pr['id'] ?>">Enquire</button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
