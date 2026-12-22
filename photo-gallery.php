<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$albumSlug = trim($_GET['album'] ?? '');
$albums = $pdo->query('SELECT * FROM photo_albums WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$activeAlbum = null;
if ($albumSlug !== '') {
    $st = $pdo->prepare('SELECT * FROM photo_albums WHERE slug = :s AND is_active = 1 LIMIT 1');
    $st->execute([':s' => $albumSlug]);
    $activeAlbum = $st->fetch();
}

$sql = 'SELECT g.*, a.title AS album_title FROM photo_gallery g INNER JOIN photo_albums a ON a.id = g.album_id WHERE g.is_active = 1 AND a.is_active = 1';
$params = [];
if ($activeAlbum) {
    $sql .= ' AND g.album_id = :aid';
    $params[':aid'] = $activeAlbum['id'];
}
$sql .= ' ORDER BY g.sort_order ASC, g.id DESC';
$pStmt = $pdo->prepare($sql);
$pStmt->execute($params);
$photos = $pStmt->fetchAll();

$metaTitle = 'Photo Gallery | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = $activeAlbum ? $activeAlbum['title'] : 'Photo Gallery';
$bannerSubtitle = $activeAlbum ? ($activeAlbum['description'] ?? '') : 'Explore our warehouses, site applications, and technical events';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a href="<?= e(siteUrl('photo-gallery')) ?>" class="btn btn-sm <?= !$activeAlbum ? 'btn-primary' : 'btn-outline-primary' ?>">All Photos</a>
      <?php foreach ($albums as $alb): ?>
        <a href="<?= e(siteUrl('photo-gallery?album=' . urlencode($alb['slug']))) ?>" class="btn btn-sm <?= ($activeAlbum && (int)$activeAlbum['id'] === (int)$alb['id']) ? 'btn-primary' : 'btn-outline-primary' ?>">
          <?= e($alb['title']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="row g-4">
      <?php foreach ($photos as $ph):
        $imgSrc = mediaUrl($ph['image']);
        $imgAltTxt = imgAlt($ph['image_alt'], $ph['title']);
      ?>
        <div class="col-sm-6 col-md-4 col-lg-3">
          <a href="<?= e($imgSrc) ?>" class="text-decoration-none" data-lightbox-src="<?= e($imgSrc) ?>" data-lightbox-alt="<?= $imgAltTxt ?>" data-lightbox-title="<?= e($ph['title']) ?>">
            <div class="hover-card">
              <div class="card-img-wrap">
                <img src="<?= e($imgSrc) ?>" alt="<?= $imgAltTxt ?>" class="card-img-top w-100" loading="lazy">
              </div>
              <div class="p-3">
                <div class="small text-primary fw-semibold"><?= e($ph['album_title']) ?></div>
                <div class="fw-semibold text-dark small"><?= e($ph['title']) ?></div>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Lightbox Modal -->
<div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-dark text-white border-0">
      <div class="modal-header border-0">
        <h6 class="modal-title" id="lightboxCaption"></h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center pt-0">
        <img id="lightboxImage" src="" alt="Gallery Preview" class="img-fluid rounded">
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
