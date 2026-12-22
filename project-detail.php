<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
$pdo = getDB();
$stmt = $pdo->prepare('SELECT * FROM projects WHERE slug = :s AND is_active = 1 LIMIT 1');
$stmt->execute([':s' => $slug]);
$project = $stmt->fetch();

if (!$project) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section-pad text-center"><h1>Project Not Found</h1><a href="' . e(siteUrl('projects')) . '" class="btn btn-primary mt-3">Back to Projects</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$metaTitle = $project['meta_title'] ?: $project['title'];
$metaDescription = $project['meta_description'] ?: $project['short_description'];
$bannerTitle = $project['title'];
$breadcrumbs = [
    ['label' => 'Our Projects', 'url' => siteUrl('projects')],
    ['label' => $project['title'], 'url' => ''],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <img src="<?= e(mediaUrl($project['image'])) ?>" alt="<?= imgAlt($project['image_alt'], $project['title']) ?>" class="img-fluid rounded-3 shadow-sm w-100" loading="lazy">
      </div>
      <div class="col-lg-6">
        <h2 class="fw-bold mb-3"><?= e($project['title']) ?></h2>
        <div class="row g-2 mb-4 small">
          <?php if (!empty($project['client_name'])): ?>
            <div class="col-sm-6"><div class="p-3 bg-light rounded"><strong>Client:</strong><br><?= e($project['client_name']) ?></div></div>
          <?php endif; ?>
          <?php if (!empty($project['location'])): ?>
            <div class="col-sm-6"><div class="p-3 bg-light rounded"><strong>Location:</strong><br><?= e($project['location']) ?></div></div>
          <?php endif; ?>
          <?php if (!empty($project['completion_date'])): ?>
            <div class="col-sm-6"><div class="p-3 bg-light rounded"><strong>Year:</strong><br><?= e($project['completion_date']) ?></div></div>
          <?php endif; ?>
        </div>
        <div class="lh-lg text-secondary mb-4"><?= $project['description'] ?></div>
        <button type="button" class="btn btn-quote" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="Similar to <?= e($project['title']) ?>">
          Request Similar Solution
        </button>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
