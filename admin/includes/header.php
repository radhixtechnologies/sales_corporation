<?php
require_once __DIR__ . '/auth.php';
requireAdminLogin();

$admin = currentAdmin();
$settings = getSiteSettings();
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
  <title><?= e($pageTitle ?? 'Dashboard') ?> | Admin Panel</title>
  <link href="<?= ASSETS_URL ?>/vendor/bootstrap.min.css" rel="stylesheet">
  <link href="<?= ASSETS_URL ?>/vendor/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= ADMIN_URL ?>/assets/css/admin.css?v=2" rel="stylesheet">
</head>
<body>
<div class="admin-wrapper">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="brand">
      <i class="bi bi-building-gear text-warning fs-5"></i>
      <span class="text-truncate"><?= e($settings['company_name'] ?? APP_NAME) ?></span>
    </div>
    <nav class="nav flex-column flex-nowrap pb-4">
      <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/index.php">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>

      <div class="nav-section">Home &amp; CMS</div>
      <a class="nav-link <?= $currentPage === 'sliders.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/sliders.php"><i class="bi bi-images"></i> Cover Slider</a>
      <a class="nav-link <?= $currentPage === 'pages.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/pages.php"><i class="bi bi-file-earmark-richtext"></i> Pages (CKEditor)</a>
      <a class="nav-link <?= $currentPage === 'director-message.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/director-message.php"><i class="bi bi-person-badge"></i> Director Message</a>
      <a class="nav-link <?= $currentPage === 'why-choose-us.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/why-choose-us.php"><i class="bi bi-award"></i> Why Choose Us</a>
      <a class="nav-link <?= $currentPage === 'timings.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/timings.php"><i class="bi bi-clock"></i> Timing</a>
      <a class="nav-link <?= $currentPage === 'menus.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/menus.php"><i class="bi bi-list-nested"></i> Menu Manager</a>

      <div class="nav-section">Catalog &amp; Work</div>
      <a class="nav-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/categories.php"><i class="bi bi-folder"></i> Categories</a>
      <a class="nav-link <?= $currentPage === 'sub-categories.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/sub-categories.php"><i class="bi bi-folder2-open"></i> Sub Categories</a>
      <a class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/products.php"><i class="bi bi-box-seam"></i> Products &amp; Services</a>
      <a class="nav-link <?= $currentPage === 'projects.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/projects.php"><i class="bi bi-kanban"></i> Our Projects</a>

      <div class="nav-section">Trust &amp; Media</div>
      <a class="nav-link <?= $currentPage === 'clients.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/clients.php"><i class="bi bi-people"></i> Trusted Clients</a>
      <a class="nav-link <?= $currentPage === 'tieups.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/tieups.php"><i class="bi bi-building-check"></i> Company Tie-Ups</a>
      <a class="nav-link <?= $currentPage === 'photo-gallery.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/photo-gallery.php"><i class="bi bi-camera"></i> Photo Gallery</a>
      <a class="nav-link <?= $currentPage === 'video-gallery.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/video-gallery.php"><i class="bi bi-camera-video"></i> Video Gallery</a>
      <a class="nav-link <?= $currentPage === 'blogs.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/blogs.php"><i class="bi bi-journal-text"></i> Blogs</a>
      <a class="nav-link <?= $currentPage === 'faqs.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/faqs.php"><i class="bi bi-question-circle"></i> FAQs</a>
      <a class="nav-link <?= $currentPage === 'locations.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/locations.php"><i class="bi bi-geo-alt"></i> Locations</a>
      <a class="nav-link <?= $currentPage === 'contact-addresses.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/contact-addresses.php"><i class="bi bi-pin-map"></i> Contact Addresses</a>
      <a class="nav-link <?= $currentPage === 'popups.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/popups.php"><i class="bi bi-window-stack"></i> Popup Banner</a>
      <a class="nav-link <?= $currentPage === 'enquiries.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/enquiries.php"><i class="bi bi-envelope-paper"></i> Enquiries</a>
      <a class="nav-link <?= $currentPage === 'site-settings.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/site-settings.php"><i class="bi bi-gear"></i> Site Settings</a>
    </nav>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-secondary btn-sm" id="sidebarToggle" type="button" aria-label="Toggle Sidebar" title="Toggle Sidebar">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h5 class="mb-0 fw-bold text-dark"><?= e($pageTitle ?? 'Dashboard') ?></h5>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="<?= BASE_URL ?>/" target="_blank" aria-label="View site" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-box-arrow-up-right me-1"></i> <span class="d-none d-sm-inline">View Site</span>
        </a>
        <div class="dropdown">
          <button class="btn btn-light btn-sm dropdown-toggle border" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle me-1"></i> <span class="d-none d-sm-inline"><?= e($admin['name']) ?></span><span class="visually-hidden">Account menu</span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= ADMIN_URL ?>/site-settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= ADMIN_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
          </ul>
        </div>
      </div>
    </header>

    <main class="admin-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>
