<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$addresses = $pdo->query('SELECT * FROM contact_addresses WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$flash = getFlash();

$metaTitle = 'Contact Us | ' . (getSiteSettings()['company_name'] ?? APP_NAME);
$bannerTitle = 'Contact Us';
$bannerSubtitle = 'Reach out for product pricing, technical support, or dealership enquiries';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/banner.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4 p-md-5">
          <h3 class="fw-bold text-primary mb-2">Send Us a Message</h3>
          <p class="text-muted small mb-4">Fill out the form below and our sales &amp; technical team will respond promptly.</p>

          <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
          <?php endif; ?>

          <form action="<?= BASE_URL ?>/submit-enquiry.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="enquiry_source" value="contact_page">
            <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;">
            <input type="hidden" name="form_ts" value="<?= time() ?>">

            <div class="row g-3">
              <div class="col-md-6">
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
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Customer Type *</label>
                <select name="customer_type" class="form-select" required>
                  <option value="Business">Business</option>
                  <option value="Distributor">Distributor</option>
                  <option value="Retailer">Retailer</option>
                  <option value="Individual">Individual</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold small">Subject</label>
                <input type="text" name="subject" class="form-control" placeholder="e.g. Bulk Order / Dealership / Site Consultation">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold small">Your Requirement *</label>
                <textarea name="requirement" class="form-control" rows="4" required></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-quote btn-lg w-100">Submit Enquiry</button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-6">
        <h3 class="fw-bold text-primary mb-4">Our Offices &amp; Maps</h3>
        <div class="d-grid gap-4">
          <?php foreach ($addresses as $addr): ?>
            <div class="card border-0 shadow-sm p-4">
              <h5 class="fw-bold mb-2"><?= e($addr['branch_name']) ?></h5>
              <p class="small text-muted mb-2"><i class="bi bi-geo-alt-fill text-warning me-2"></i><?= e($addr['address']) ?></p>
              <?php if (!empty($addr['phone'])): ?><p class="small mb-1"><i class="bi bi-telephone-fill text-warning me-2"></i><?= e($addr['phone']) ?></p><?php endif; ?>
              <?php if (!empty($addr['email'])): ?><p class="small mb-3"><i class="bi bi-envelope-fill text-warning me-2"></i><?= e($addr['email']) ?></p><?php endif; ?>
              <?php if (!empty($addr['map_embed_url'])): ?>
                <div class="ratio ratio-16x9 rounded overflow-hidden border">
                  <iframe src="<?= e($addr['map_embed_url']) ?>" title="Map for <?= e($addr['branch_name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
