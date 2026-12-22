<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
$pdo = getDB();
$stmt = $pdo->prepare('SELECT * FROM blogs WHERE slug = :s AND is_active = 1 LIMIT 1');
$stmt->execute([':s' => $slug]);
$blog = $stmt->fetch();

if (!$blog) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section-pad text-center"><h1>Article Not Found</h1><a href="' . e(siteUrl('blogs')) . '" class="btn btn-primary mt-3">Back to Blogs</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$metaTitle = $blog['meta_title'] ?: $blog['title'];
$metaDescription = $blog['meta_description'] ?: $blog['short_excerpt'];
$bannerTitle = $blog['title'];
$breadcrumbs = [
    ['label' => 'Blogs', 'url' => siteUrl('blogs')],
    ['label' => $blog['title'], 'url' => ''],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <div class="mb-3 text-muted small">
          <i class="bi bi-calendar3 me-1"></i>Published on <?= e(formatDate($blog['published_date'])) ?> &middot; By <strong><?= e($blog['author']) ?></strong>
        </div>
        <img src="<?= e(mediaUrl($blog['image'])) ?>" alt="<?= imgAlt($blog['image_alt'], $blog['title']) ?>" class="img-fluid rounded-3 shadow-sm mb-4 w-100" style="max-height:420px;object-fit:cover;" loading="lazy">
        <div class="lh-lg text-secondary fs-6">
          <?= $blog['content'] ?>
        </div>
        <hr class="my-5">
        <a href="<?= e(siteUrl('blogs')) ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Back to All Blogs</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
