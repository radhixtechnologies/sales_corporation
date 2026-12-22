<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$directors = $pdo->query('SELECT * FROM director_messages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$metaTitle = 'Director Message | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Director Message';
$bannerSubtitle = 'Leadership perspective and commitment to quality supply';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <?php foreach ($directors as $dir): ?>
      <div class="card border-0 shadow-sm mb-5 overflow-hidden">
        <div class="row g-0 align-items-center">
          <div class="col-lg-4 bg-light p-4 text-center">
            <img src="<?= e(mediaUrl($dir['photo'])) ?>" alt="<?= imgAlt($dir['photo_alt'], $dir['director_name']) ?>" class="img-fluid rounded-3 shadow-sm mb-3" style="max-height:360px;object-fit:cover;" loading="lazy">
            <h5 class="fw-bold mb-1"><?= e($dir['director_name']) ?></h5>
            <div class="text-primary small fw-semibold"><?= e($dir['designation']) ?></div>
          </div>
          <div class="col-lg-8 p-4 p-lg-5">
            <?php if (!empty($dir['quote'])): ?>
              <blockquote class="blockquote border-start border-4 border-warning ps-3 mb-4 text-primary fst-italic">
                "<?= e($dir['quote']) ?>"
              </blockquote>
            <?php endif; ?>
            <div class="lh-lg text-secondary"><?= $dir['message'] ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
