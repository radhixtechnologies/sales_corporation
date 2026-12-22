<?php
require_once __DIR__ . '/includes/functions.php';

function youtubeEmbedUrl(?string $url): ?string
{
    $url = trim((string) $url);
    if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([a-zA-Z0-9_-]{11})~', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    return null;
}

$pdo = getDB();
$videos = $pdo->query('SELECT * FROM video_gallery WHERE is_active = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();

$metaTitle = 'Video Gallery | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Video Gallery';
$bannerSubtitle = 'Product application guides, site demos, and technical walkthroughs';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($videos as $vid):
        $embed = ($vid['video_type'] === 'youtube') ? youtubeEmbedUrl($vid['youtube_url']) : null;
      ?>
        <div class="col-md-6">
          <div class="hover-card d-flex flex-column">
            <div class="ratio ratio-16x9 bg-dark">
              <?php if ($embed): ?>
                <iframe src="<?= e($embed) ?>" title="<?= e($vid['title']) ?>" allowfullscreen loading="lazy"></iframe>
              <?php elseif ($vid['video_type'] === 'upload' && !empty($vid['video_file'])): ?>
                <video controls poster="<?= e(mediaUrl($vid['thumbnail'])) ?>" preload="metadata">
                  <source src="<?= e(mediaUrl($vid['video_file'])) ?>">
                </video>
              <?php else: ?>
                <img src="<?= e(mediaUrl($vid['thumbnail'])) ?>" alt="<?= imgAlt($vid['thumbnail_alt'], $vid['title']) ?>" class="w-100 h-100 object-fit-cover" loading="lazy">
              <?php endif; ?>
            </div>
            <div class="p-4">
              <h5 class="fw-bold mb-2"><?= e($vid['title']) ?></h5>
              <?php if (!empty($vid['description'])): ?>
                <p class="text-muted small mb-0"><?= e($vid['description']) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
