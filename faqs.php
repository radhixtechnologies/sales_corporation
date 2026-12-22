<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$faqs = $pdo->query('SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$metaTitle = 'FAQs | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Frequently Asked Questions';
$bannerSubtitle = 'Answers to common questions about ordering, technical datasheets, and delivery';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <div class="accordion shadow-sm" id="faqAccordion">
          <?php foreach ($faqs as $idx => $fq): ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="faqHead<?= $idx ?>">
                <button class="accordion-button <?= $idx > 0 ? 'collapsed' : '' ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody<?= $idx ?>" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                  <?= e($fq['question']) ?>
                </button>
              </h2>
              <div id="faqBody<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary lh-lg">
                  <?= $fq['answer'] ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
