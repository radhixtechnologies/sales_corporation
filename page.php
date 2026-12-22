<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? 'about-us');
$pdo = getDB();
$stmt = $pdo->prepare('SELECT * FROM pages WHERE slug = :s AND is_active = 1 LIMIT 1');
$stmt->execute([':s' => $slug]);
$page = $stmt->fetch();

if (!$page) {
    http_response_code(404);
    $metaTitle = 'Page Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section-pad text-center"><h1>404 - Page Not Found</h1><p class="text-muted">The requested page could not be found.</p><a href="' . BASE_URL . '/" class="btn btn-primary">Return Home</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$metaTitle = $page['meta_title'] ?: $page['title'];
$metaDescription = $page['meta_description'] ?: '';
$bannerTitle = $page['title'];
$bannerSubtitle = $page['subtitle'] ?? '';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-5 align-items-start">
      <?php if (!empty($page['featured_image'])): ?>
        <div class="col-lg-5">
          <img src="<?= e(mediaUrl($page['featured_image'])) ?>" alt="<?= imgAlt($page['image_alt'], $page['title']) ?>" class="img-fluid rounded-3 shadow-sm w-100" loading="lazy">
        </div>
        <div class="col-lg-7">
      <?php else: ?>
        <div class="col-12">
      <?php endif; ?>
          <div class="cms-content lh-lg">
            <?= $page['content'] ?>
          </div>
        </div>
    </div>

    <?php if ($slug === 'why-choose-us'):
      $cards = $pdo->query('SELECT * FROM why_choose_us WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    ?>
      <div class="row g-4 mt-4 pt-3">
        <?php foreach ($cards as $wc): ?>
          <div class="col-md-4">
            <div class="why-card text-center">
              <?php if (!empty($wc['image'])): ?>
                <img src="<?= e(mediaUrl($wc['image'])) ?>" alt="<?= imgAlt($wc['image_alt'], $wc['title']) ?>" class="img-fluid rounded mb-3 w-100" style="height:170px;object-fit:cover;" loading="lazy">
              <?php endif; ?>
              <div class="icon-badge"><i class="<?= e($wc['icon_class'] ?: 'bi bi-shield-check') ?>"></i></div>
              <h5 class="fw-bold mb-2"><?= e($wc['title']) ?></h5>
              <p class="text-muted small mb-0"><?= e($wc['short_description']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($slug === 'timing'):
      $timings = $pdo->query('SELECT * FROM timings WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    ?>
      <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-primary text-white fw-bold py-3"><i class="bi bi-clock me-2"></i>Weekly Operating Schedule</div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Day(s)</th><th>Hours</th><th>Notes</th></tr></thead>
            <tbody>
              <?php foreach ($timings as $tm): ?>
                <tr>
                  <td class="fw-semibold"><?= e($tm['day_label']) ?></td>
                  <td><?= $tm['is_closed'] ? '<span class="badge bg-danger">Closed</span>' : '<span class="badge bg-success">' . e($tm['open_time'] . ' - ' . $tm['close_time']) . '</span>' ?></td>
                  <td class="text-muted small"><?= e($tm['note']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
