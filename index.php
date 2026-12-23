<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$settings = getSiteSettings();
$metaTitle = $settings['default_meta_title'] ?? APP_NAME;
$metaDescription = $settings['default_meta_description'] ?? '';

[$sliders, $services, $about, $whyCards, $projects, $blogs, $clients, $tieups] = publicRows('home', static function () use ($pdo): array {
    $sliders  = $pdo->query('SELECT * FROM cover_sliders WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $services = $pdo->query('SELECT * FROM products WHERE is_active = 1 AND is_featured_service = 1 ORDER BY sort_order ASC, id ASC LIMIT 6')->fetchAll();
    $about    = $pdo->query("SELECT * FROM pages WHERE slug = 'about-us' AND is_active = 1 LIMIT 1")->fetch();
    $whyCards = $pdo->query('SELECT * FROM why_choose_us WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 3')->fetchAll();
    $projects = $pdo->query('SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 3')->fetchAll();
    $blogs    = $pdo->query('SELECT * FROM blogs WHERE is_active = 1 ORDER BY published_date DESC, sort_order ASC LIMIT 3')->fetchAll();
    $clients  = $pdo->query('SELECT * FROM clients WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $tieups   = $pdo->query('SELECT * FROM company_tieups WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    return [$sliders, $services, $about, $whyCards, $projects, $blogs, $clients, $tieups];
});

require_once __DIR__ . '/includes/header.php';
?>

<!-- 1. Cover Slider -->
<?php if (!empty($sliders)): ?>
<section class="hero-slider">
  <div id="homeCoverSlider" class="carousel slide carousel-fade" data-bs-ride="carousel">
    <div class="carousel-indicators">
      <?php foreach ($sliders as $i => $s): ?>
        <button type="button" data-bs-target="#homeCoverSlider" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
    <div class="carousel-inner">
      <?php foreach ($sliders as $i => $s): ?>
        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
          <img src="<?= e(mediaUrl($s['image'])) ?>" alt="<?= imgAlt($s['image_alt'], $s['heading']) ?>" <?= $i > 0 ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
          <div class="hero-overlay">
            <div class="container">
              <div class="col-lg-8">
                <h1 class="mb-3"><?= e($s['heading']) ?></h1>
                <?php if (!empty($s['subheading'])): ?>
                  <p class="mb-4"><?= e($s['subheading']) ?></p>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-3">
                  <?php if (!empty($s['btn1_text'])): ?>
                    <a href="<?= e(siteUrl($s['btn1_link'] ?: 'about-us')) ?>" class="btn btn-quote btn-lg px-4"><?= e($s['btn1_text']) ?></a>
                  <?php endif; ?>
                  <?php if (!empty($s['btn2_text'])): ?>
                    <a href="<?= e(siteUrl($s['btn2_link'] ?: 'contact-us')) ?>" class="btn btn-outline-light btn-lg px-4"><?= e($s['btn2_text']) ?></a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#homeCoverSlider" data-bs-slide="prev" aria-label="Previous Slide">
      <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#homeCoverSlider" data-bs-slide="next" aria-label="Next Slide">
      <span class="carousel-control-next-icon"></span>
    </button>
  </div>
</section>
<?php endif; ?>

<!-- 2. Services Cards with Read More -->
<section class="section-pad bg-light">
  <div class="container">
    <div class="text-center section-heading">
      <span class="section-eyebrow"><?= e($settings['home_services_eyebrow'] ?? 'What We Supply') ?></span>
      <h2 class="section-title"><?= e($settings['home_services_title'] ?? 'Products & Engineering Services') ?></h2>
      <div class="section-divider mx-auto"></div>
    </div>
    <div class="row g-4">
      <?php foreach ($services as $srv): ?>
        <div class="col-md-6 col-lg-4">
          <div class="hover-card d-flex flex-column">
            <div class="card-img-wrap">
              <img src="<?= e(mediaUrl($srv['image'])) ?>" alt="<?= imgAlt($srv['image_alt'], $srv['name']) ?>" class="card-img-top w-100" loading="lazy">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <h5 class="fw-bold text-dark mb-2"><?= e($srv['name']) ?></h5>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($srv['short_description']) ?></p>
              <div>
                <a href="<?= e(siteUrl('product/' . urlencode($srv['slug']))) ?>" class="btn btn-outline-primary btn-sm fw-semibold">
                  Read More <i class="bi bi-arrow-right ms-1"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4 pt-2">
      <a href="<?= e(siteUrl('products')) ?>" class="btn btn-primary px-4">Explore All Products &amp; Services</a>
    </div>
  </div>
</section>

<!-- 3. About Us: Image + Short Text -->
<?php if ($about): ?>
<section class="section-pad">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <img src="<?= e(mediaUrl($about['featured_image'])) ?>" alt="<?= imgAlt($about['image_alt'], $about['title']) ?>" class="img-fluid rounded-3 shadow-sm w-100" loading="lazy">
      </div>
      <div class="col-lg-6">
        <span class="section-eyebrow">Who We Are</span>
        <h2 class="section-title"><?= e($about['title']) ?></h2>
        <div class="section-divider mb-3"></div>
        <?php if (!empty($about['subtitle'])): ?>
          <p class="lead text-secondary fw-semibold mb-3"><?= e($about['subtitle']) ?></p>
        <?php endif; ?>
        <div class="text-muted lh-lg mb-4">
          <?= mb_substr(strip_tags($about['content']), 0, 380) ?>...
        </div>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= e(siteUrl('about-us')) ?>" class="btn btn-primary px-4">Know More About Us</a>
          <a href="<?= e(siteUrl('director-message')) ?>" class="btn btn-outline-secondary px-4">Director Message</a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 4. Why Choose Us: 3 Image/Icon Cards -->
<section class="section-pad bg-light">
  <div class="container">
    <div class="text-center section-heading">
      <span class="section-eyebrow"><?= e($settings['home_why_eyebrow'] ?? 'Our Advantage') ?></span>
      <h2 class="section-title"><?= e($settings['home_why_title'] ?? 'Why Choose Us') ?></h2>
      <div class="section-divider mx-auto"></div>
    </div>
    <div class="row g-4">
      <?php foreach ($whyCards as $wc): ?>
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
  </div>
</section>

<!-- 5. Our Projects -->
<section class="section-pad">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end section-heading gap-3">
      <div>
        <span class="section-eyebrow"><?= e($settings['home_projects_eyebrow'] ?? 'Proven Execution') ?></span>
        <h2 class="section-title mb-2"><?= e($settings['home_projects_title'] ?? 'Our Projects') ?></h2>
        <div class="section-divider"></div>
      </div>
      <a href="<?= e(siteUrl('projects')) ?>" class="btn btn-outline-primary">View All Projects</a>
    </div>
    <div class="row g-4">
      <?php foreach ($projects as $proj): ?>
        <div class="col-md-6 col-lg-4">
          <div class="hover-card d-flex flex-column">
            <div class="card-img-wrap">
              <img src="<?= e(mediaUrl($proj['image'])) ?>" alt="<?= imgAlt($proj['image_alt'], $proj['title']) ?>" class="card-img-top w-100" loading="lazy">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="small text-muted mb-1"><i class="bi bi-geo-alt text-warning me-1"></i><?= e($proj['location']) ?></div>
              <h5 class="fw-bold mb-2"><?= e($proj['title']) ?></h5>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($proj['short_description']) ?></p>
              <a href="<?= e(siteUrl('project/' . urlencode($proj['slug']))) ?>" class="btn btn-sm btn-outline-primary align-self-start">
                View Case Study <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 6. Call-to-Action Band -->
<section class="cta-band">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <h2 class="fw-bold mb-2"><?= e($settings['cta_title'] ?? 'Need Technical Guidance or Bulk Project Pricing?') ?></h2>
        <p class="mb-0 opacity-90"><?= e($settings['cta_subtitle'] ?? 'Speak with our supply specialists for product selection and fast dispatch.') ?></p>
      </div>
      <div class="col-lg-4 text-lg-end">
        <a href="<?= e(siteUrl($settings['cta_button_link'] ?: 'contact-us')) ?>" class="btn btn-quote btn-lg px-4">
          <i class="bi bi-telephone-outbound me-2"></i><?= e($settings['cta_button_text'] ?: 'Contact Us') ?>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- 7. Latest Blogs: 3 Cards -->
<section class="section-pad bg-light">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end section-heading gap-3">
      <div>
        <span class="section-eyebrow"><?= e($settings['home_blogs_eyebrow'] ?? 'Knowledge Center') ?></span>
        <h2 class="section-title mb-2"><?= e($settings['home_blogs_title'] ?? 'Latest Blogs & Insights') ?></h2>
        <div class="section-divider"></div>
      </div>
      <a href="<?= e(siteUrl('blogs')) ?>" class="btn btn-outline-primary">Read All Articles</a>
    </div>
    <div class="row g-4">
      <?php foreach ($blogs as $b): ?>
        <div class="col-md-4">
          <div class="hover-card d-flex flex-column">
            <div class="card-img-wrap">
              <img src="<?= e(mediaUrl($b['image'])) ?>" alt="<?= imgAlt($b['image_alt'], $b['title']) ?>" class="card-img-top w-100" loading="lazy">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="small text-muted mb-2">
                <i class="bi bi-calendar3 me-1"></i><?= e(formatDate($b['published_date'])) ?> &middot; <?= e($b['author']) ?>
              </div>
              <h5 class="fw-bold mb-2"><?= e($b['title']) ?></h5>
              <p class="text-muted small flex-grow-1 mb-3"><?= e($b['short_excerpt']) ?></p>
              <a href="<?= e(siteUrl('blog/' . urlencode($b['slug']))) ?>" class="btn btn-sm btn-outline-primary align-self-start">
                Read Article <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 8. Our Trusted Clients & Company Tie Ups: Logo Carousels -->
<section class="section-pad">
  <div class="container">
    <?php if (!empty($clients)): ?>
      <div class="text-center section-heading">
        <span class="section-eyebrow"><?= e($settings['home_clients_eyebrow'] ?? 'Who Trusts Us') ?></span>
        <h2 class="section-title"><?= e($settings['home_clients_title'] ?? 'Our Trusted Clients') ?></h2>
        <div class="section-divider mx-auto"></div>
      </div>
      <div class="logo-marquee mb-5">
        <div class="logo-track">
          <?php foreach (array_merge($clients, $clients) as $cl): ?>
            <div class="logo-tile">
              <img src="<?= e(mediaUrl($cl['logo'])) ?>" alt="<?= imgAlt($cl['logo_alt'], $cl['name']) ?>" loading="lazy">
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($tieups)): ?>
      <div class="text-center section-heading pt-3">
        <span class="section-eyebrow"><?= e($settings['home_tieups_eyebrow'] ?? 'Authorized Alliances') ?></span>
        <h2 class="section-title"><?= e($settings['home_tieups_title'] ?? 'Company Tie-Ups') ?></h2>
        <div class="section-divider mx-auto"></div>
      </div>
      <div class="logo-marquee">
        <div class="logo-track">
          <?php foreach (array_merge($tieups, $tieups) as $tu): ?>
            <div class="logo-tile">
              <img src="<?= e(mediaUrl($tu['logo'])) ?>" alt="<?= imgAlt($tu['logo_alt'], $tu['name']) ?>" loading="lazy">
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
