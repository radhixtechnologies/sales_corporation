<?php
$pdo = getDB();
$settings = getSiteSettings();
$footerCategories = array_slice($navCategories, 0, 6);
[$footerAddresses, $footerTimings] = publicRows('footer', static function () use ($pdo): array {
    $footerAddresses  = $pdo->query('SELECT * FROM contact_addresses WHERE is_active = 1 AND show_in_footer = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $footerTimings    = $pdo->query('SELECT * FROM timings WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    return [$footerAddresses, $footerTimings];
});

// Active scheduled popup
$today = date('Y-m-d');
$popupStmt = $pdo->prepare('SELECT * FROM popups WHERE is_active = 1 AND (start_date IS NULL OR start_date <= :t1) AND (end_date IS NULL OR end_date >= :t2) ORDER BY id DESC LIMIT 1');
$popupStmt->execute([':t1' => $today, ':t2' => $today]);
$activePopup = $popupStmt->fetch();
?>

<!-- Footer -->
<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-3 col-md-6">
        <h5>About <?= e($settings['company_name'] ?? APP_NAME) ?></h5>
        <p class="small lh-lg"><?= e($settings['footer_about'] ?? '') ?></p>
        <div class="d-flex gap-2 mt-3">
          <?php if (!empty($settings['facebook_url'])): ?><a href="<?= e($settings['facebook_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" aria-label="Facebook"><i class="bi bi-facebook"></i></a><?php endif; ?>
          <?php if (!empty($settings['instagram_url'])): ?><a href="<?= e($settings['instagram_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" aria-label="Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
          <?php if (!empty($settings['linkedin_url'])): ?><a href="<?= e($settings['linkedin_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a><?php endif; ?>
          <?php if (!empty($settings['youtube_url'])): ?><a href="<?= e($settings['youtube_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" aria-label="YouTube"><i class="bi bi-youtube"></i></a><?php endif; ?>
        </div>
      </div>

      <div class="col-lg-3 col-md-6">
        <h5>Products &amp; Services</h5>
        <ul class="list-unstyled small d-grid gap-2">
          <?php foreach ($footerCategories as $fc): ?>
            <li><a href="<?= e(siteUrl('products?category=' . urlencode($fc['slug']))) ?>"><i class="bi bi-chevron-right text-warning me-1"></i> <?= e($fc['name']) ?></a></li>
          <?php endforeach; ?>
          <li><a href="<?= e(siteUrl('projects')) ?>"><i class="bi bi-chevron-right text-warning me-1"></i> Our Projects</a></li>
          <li><a href="<?= e(siteUrl('clients')) ?>"><i class="bi bi-chevron-right text-warning me-1"></i> Trusted Clients</a></li>
        </ul>
      </div>

      <div class="col-lg-3 col-md-6">
        <h5>Business Timing</h5>
        <ul class="list-unstyled small d-grid gap-2 mb-3">
          <?php foreach ($footerTimings as $ft): ?>
            <li>
              <strong class="text-white"><?= e($ft['day_label']) ?>:</strong><br>
              <?= $ft['is_closed'] ? '<span class="text-warning">Closed</span>' : e($ft['open_time'] . ' - ' . $ft['close_time']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="small">
          <?php if (!empty($settings['primary_phone'])): ?>
            <div class="mb-1"><i class="bi bi-telephone text-warning me-2"></i><a href="tel:<?= e(preg_replace('/\s+/', '', $settings['primary_phone'])) ?>"><?= e($settings['primary_phone']) ?></a></div>
          <?php endif; ?>
          <?php if (!empty($settings['secondary_phone'])): ?>
            <div class="mb-1"><i class="bi bi-telephone text-warning me-2"></i><a href="tel:<?= e(preg_replace('/\s+/', '', $settings['secondary_phone'])) ?>"><?= e($settings['secondary_phone']) ?></a></div>
          <?php endif; ?>
          <?php if (!empty($settings['primary_email'])): ?>
            <div><i class="bi bi-envelope text-warning me-2"></i><a href="mailto:<?= e($settings['primary_email']) ?>"><?= e($settings['primary_email']) ?></a></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-3 col-md-6">
        <h5>Our Addresses</h5>
        <div class="d-grid gap-3 small">
          <?php foreach ($footerAddresses as $fa): ?>
            <div>
              <div class="fw-semibold text-white"><?= e($fa['branch_name']) ?></div>
              <div><?= e($fa['address']) ?></div>
              <?php if (!empty($fa['phone'])): ?><div class="text-warning"><?= e($fa['phone']) ?></div><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
      <div><?= e($settings['copyright_text'] ?? ('© ' . date('Y') . ' ' . ($settings['company_name'] ?? APP_NAME))) ?></div>
      <div class="d-flex gap-3">
        <a href="<?= e(siteUrl('faqs')) ?>">FAQs</a>
        <a href="<?= e(siteUrl('locations')) ?>">Locations</a>
        <a href="<?= e(siteUrl('contact-us')) ?>">Contact Us</a>
      </div>
    </div>
  </div>
</footer>

<?php if (!empty($settings['whatsapp_number'])): ?>
  <a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $settings['whatsapp_number'])) ?>" target="_blank" rel="noopener" class="whatsapp-float" aria-label="Chat on WhatsApp">
    <i class="bi bi-whatsapp"></i>
  </a>
<?php endif; ?>

<?php
$mobileSection = match (basename($_SERVER['SCRIPT_NAME'])) {
    'index.php' => 'Home',
    'services.php', 'category.php', 'sub-category.php' => 'Services',
    'products.php', 'product-detail.php' => 'Products',
    'contact-us.php' => 'Contact',
    default => ''
};
?>
<nav class="mobile-tabs d-lg-none" aria-label="Quick navigation">
  <?php foreach ([
    ['Home', '', 'house-door'],
    ['Services', 'services', 'grid'],
    ['Get Quote', null, 'plus-lg'],
    ['Products', 'products', 'box-seam'],
    ['Contact', 'contact-us', 'headset']
  ] as [$label, $route, $icon]): ?>
    <?php if ($route === null): ?>
      <button type="button" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="" aria-haspopup="dialog">
        <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i><?= $label ?>
      </button>
    <?php else: ?>
      <a href="<?= e(BASE_URL . '/' . $route) ?>" <?= $mobileSection === $label ? 'aria-current="page"' : '' ?>>
        <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i><?= $label ?>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>

<!-- Get Quote Modal -->
<div class="modal fade" id="getQuoteModal" tabindex="-1" aria-labelledby="getQuoteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold" id="getQuoteModalLabel"><i class="bi bi-chat-square-quote me-2"></i>Request a Quote</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="getQuoteForm" action="<?= BASE_URL ?>/submit-enquiry.php" method="post">
        <div class="modal-body p-4">
          <?= csrfField() ?>
          <input type="hidden" name="enquiry_source" id="quoteSource" value="quote_popup">
          <input type="hidden" name="product_id" id="quoteProductId" value="">
          <input type="hidden" name="product_name" id="quoteProductName" value="">
          <!-- Honeypot anti-spam -->
          <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;">
          <input type="hidden" name="form_ts" value="<?= time() ?>">

          <div id="quoteFormAlert" class="d-none"></div>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold small">Full Name *</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Phone Number *</label>
              <input type="tel" name="phone" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Email Address *</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Customer Type *</label>
              <select name="customer_type" class="form-select" required>
                <option value="Business">Business</option>
                <option value="Distributor">Distributor</option>
                <option value="Retailer">Retailer</option>
                <option value="Individual">Individual</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Requirement Details *</label>
              <textarea name="requirement" id="quoteRequirement" class="form-control" rows="3" placeholder="Mention product, quantity, and site location..." required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-quote">Submit Quote Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Admin-Controlled Popup (Once Per Session) -->
<?php if ($activePopup): ?>
  <div class="modal fade" id="promoPopupModal" data-popup-id="<?= (int) $activePopup['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg overflow-hidden">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-primary"><?= e($activePopup['title']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if (!empty($activePopup['image'])): ?>
            <img src="<?= e(mediaUrl($activePopup['image'])) ?>" alt="<?= imgAlt($activePopup['image_alt'], $activePopup['title']) ?>" class="img-fluid rounded mb-3 w-100" loading="lazy">
          <?php endif; ?>
          <div class="small text-secondary"><?= $activePopup['content'] ?></div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Dismiss</button>
          <?php if (!empty($activePopup['button_text'])): ?>
            <a href="<?= e(siteUrl($activePopup['button_link'] ?: 'contact-us')) ?>" class="btn btn-quote btn-sm"><?= e($activePopup['button_text']) ?></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script src="<?= ASSETS_URL ?>/vendor/bootstrap.bundle.min.js"></script>
<script src="<?= ASSETS_URL ?>/js/main.js"></script>
</body>
</html>
