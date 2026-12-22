<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();
$counts = [
    'products'  => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'projects'  => (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
    'blogs'     => (int) $pdo->query('SELECT COUNT(*) FROM blogs')->fetchColumn(),
    'enquiries' => (int) $pdo->query('SELECT COUNT(*) FROM enquiries')->fetchColumn(),
    'new_enq'   => (int) $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn(),
];

$recentEnquiries = $pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 6')->fetchAll();

$editMap = [
    ['Logo, Colors & Footer', 'Update company name, logo, theme colors, top bar & CTA band', 'bi-palette', 'site-settings.php'],
    ['Navigation Menu', 'Edit header menu items, order, and dropdown sub-links', 'bi-list-nested', 'menus.php'],
    ['Home Cover Slider', 'Add/edit hero banner images, headings & buttons', 'bi-images', 'sliders.php'],
    ['CMS Pages (CKEditor)', 'Edit About Us, Mission & Vision, Why Choose Us, Timing', 'bi-file-earmark-richtext', 'pages.php'],
    ['Director Message', 'Edit director photo, quote, and full message', 'bi-person-badge', 'director-message.php'],
    ['Why Choose Us Cards', 'Edit the 3 highlight cards on Home & Why Choose Us page', 'bi-award', 'why-choose-us.php'],
    ['Categories & Sub Categories', 'Organize Products & Services dropdown hierarchy', 'bi-folder', 'categories.php'],
    ['Products & Services', 'Add/edit products, specs, images & Home featured cards', 'bi-box-seam', 'products.php'],
    ['Our Projects', 'Manage project case studies, client names & images', 'bi-kanban', 'projects.php'],
    ['Trusted Clients & Tie-Ups', 'Update client logos and company tie-up carousels', 'bi-people', 'clients.php'],
    ['Photo & Video Gallery', 'Manage photo albums, lightbox photos & YouTube/MP4 videos', 'bi-camera', 'photo-gallery.php'],
    ['Blogs, FAQs & Popup', 'Publish blog articles, FAQs & scheduled session popup', 'bi-journal-text', 'blogs.php'],
    ['Locations & Addresses', 'Manage branch locations, Google Maps & footer addresses', 'bi-geo-alt', 'locations.php'],
    ['Timing & Enquiries', 'Edit business hours and view/export CSV customer leads', 'bi-envelope-paper', 'enquiries.php'],
];
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card"><div class="card-body d-flex align-items-center justify-content-between">
      <div><div class="text-muted small fw-semibold">Products &amp; Services</div><div class="fs-3 fw-bold"><?= $counts['products'] ?></div></div>
      <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-box-seam"></i></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card"><div class="card-body d-flex align-items-center justify-content-between">
      <div><div class="text-muted small fw-semibold">Our Projects</div><div class="fs-3 fw-bold"><?= $counts['projects'] ?></div></div>
      <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-kanban"></i></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card"><div class="card-body d-flex align-items-center justify-content-between">
      <div><div class="text-muted small fw-semibold">Total Enquiries</div><div class="fs-3 fw-bold"><?= $counts['enquiries'] ?> <span class="badge bg-danger fs-6 align-middle"><?= $counts['new_enq'] ?> new</span></div></div>
      <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-envelope-paper"></i></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card"><div class="card-body d-flex align-items-center justify-content-between">
      <div><div class="text-muted small fw-semibold">Blogs &amp; Updates</div><div class="fs-3 fw-bold"><?= $counts['blogs'] ?></div></div>
      <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-journal-text"></i></div>
    </div></div>
  </div>
</div>

<!-- Full Website Quick-Edit Map -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Any Part of Your Website</h6>
    <a href="<?= BASE_URL ?>/" target="_blank" class="btn btn-sm btn-outline-primary">Open Live Website</a>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <?php foreach ($editMap as [$title, $desc, $icon, $file]): ?>
        <div class="col-md-6 col-xl-4">
          <a href="<?= ADMIN_URL . '/' . e($file) ?>" class="text-decoration-none">
            <div class="border rounded-3 p-3 h-100 d-flex align-items-start gap-3 bg-light bg-opacity-50">
              <div class="stat-icon bg-primary bg-opacity-10 text-primary flex-shrink-0"><i class="bi <?= e($icon) ?>"></i></div>
              <div>
                <div class="fw-bold text-dark small mb-1"><?= e($title) ?></div>
                <div class="text-muted" style="font-size:0.78rem;"><?= e($desc) ?></div>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
    <h6 class="mb-0 fw-bold">Recent Enquiries</h6>
    <a href="<?= ADMIN_URL ?>/enquiries.php" class="btn btn-sm btn-outline-primary">View All &amp; Export CSV</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>Name</th><th>Type</th><th>Source</th><th>Status</th><th>Date</th></tr>
      </thead>
      <tbody>
        <?php if (empty($recentEnquiries)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No enquiries received yet.</td></tr>
        <?php else: ?>
          <?php foreach ($recentEnquiries as $enq): ?>
            <tr>
              <td><div class="fw-semibold"><?= e($enq['name']) ?></div><div class="small text-muted"><?= e($enq['phone']) ?> &middot; <?= e($enq['email']) ?></div></td>
              <td><span class="badge bg-secondary-subtle text-dark"><?= e($enq['customer_type']) ?></span></td>
              <td class="small"><?= e(str_replace('_', ' ', ucfirst($enq['enquiry_source']))) ?></td>
              <td>
                <?php $badge = $enq['status'] === 'new' ? 'danger' : ($enq['status'] === 'read' ? 'warning' : 'success'); ?>
                <span class="badge bg-<?= $badge ?>"><?= e(ucfirst($enq['status'])) ?></span>
              </td>
              <td class="small text-muted"><?= e(formatDate($enq['created_at'], 'd M Y, h:i A')) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
