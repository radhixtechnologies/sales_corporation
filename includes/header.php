<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

$settings = getSiteSettings();
$pdo = getDB();
[$menuTree, $navCategories, $navSubCatsRaw, $navProdsRaw] = publicRows('navigation', static function () use ($pdo): array {
    $menuTree = getMenuTree();

    // Fetch active Category > Sub Category > Products for multi-level Products & Services menu
    $navCategories = $pdo->query('SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $navSubCatsRaw = $pdo->query('SELECT id, category_id, name, slug FROM sub_categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $navProdsRaw   = $pdo->query('SELECT id, category_id, sub_category_id, name, slug FROM products WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    return [$menuTree, $navCategories, $navSubCatsRaw, $navProdsRaw];
});

$navSubCatsByCat = [];
foreach ($navSubCatsRaw as $sc) {
    $navSubCatsByCat[$sc['category_id']][] = $sc;
}
$navProdsBySub = [];
$navProdsByCatDirect = [];
foreach ($navProdsRaw as $pr) {
    if (!empty($pr['sub_category_id'])) {
        $navProdsBySub[$pr['sub_category_id']][] = $pr;
    } else {
        $navProdsByCatDirect[$pr['category_id']][] = $pr;
    }
}

$pageMetaTitle = !empty($metaTitle) ? $metaTitle : ($settings['default_meta_title'] ?? APP_NAME);
$pageMetaDesc  = !empty($metaDescription) ? $metaDescription : ($settings['default_meta_description'] ?? '');
$companyName   = $settings['company_name'] ?? APP_NAME;
$currentUri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

function isNavItemActive(array $item, string $currentUri): bool
{
    $url = trim((string) ($item['url'] ?? ''), '/');
    if ($url === $currentUri) {
        return true;
    }
    foreach ($item['children'] ?? [] as $child) {
        if (trim((string) ($child['url'] ?? ''), '/') === $currentUri) {
            return true;
        }
    }
    if ($url === 'services' && str_starts_with($currentUri, 'services')) {
        return true;
    }
    if ($url === 'products' && str_starts_with($currentUri, 'product')) {
        return true;
    }
    if ($url === 'projects' && str_starts_with($currentUri, 'project')) {
        return true;
    }
    if ($url === 'blogs' && str_starts_with($currentUri, 'blog')) {
        return true;
    }
    return false;
}

function navIcon(array $item): string
{
    $url = strtolower(trim((string) ($item['url'] ?? ''), '/'));
    $title = strtolower(trim((string) ($item['title'] ?? '')));
    if ($url === '' || $title === 'home') return 'bi-house-door';
    if (str_contains($url, 'about') || str_contains($title, 'about')) return 'bi-building';
    if (str_contains($url, 'product') || str_contains($title, 'product')) return 'bi-box-seam';
    if (str_contains($url, 'project') || str_contains($title, 'project')) return 'bi-kanban';
    if (str_contains($url, 'gallery') || str_contains($title, 'gallery')) return 'bi-images';
    if (str_contains($url, 'tie-up') || str_contains($title, 'tie up')) return 'bi-building-check';
    if (str_contains($url, 'location') || str_contains($title, 'location')) return 'bi-geo-alt';
    if (str_contains($url, 'faq') || str_contains($title, 'faq')) return 'bi-question-circle';
    if (str_contains($url, 'contact') || str_contains($title, 'contact')) return 'bi-telephone';
    return 'bi-grid';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageMetaTitle) ?></title>
  <?php if ($pageMetaDesc !== ''): ?>
    <meta name="description" content="<?= e($pageMetaDesc) ?>">
  <?php endif; ?>
  <?php if (!empty($settings['favicon'])): ?>
    <link rel="icon" href="<?= e(mediaUrl($settings['favicon'])) ?>">
  <?php endif; ?>
  <link rel="preload" href="<?= ASSETS_URL ?>/vendor/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link href="<?= ASSETS_URL ?>/vendor/bootstrap.min.css" rel="stylesheet">
  <link href="<?= ASSETS_URL ?>/vendor/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= ASSETS_URL ?>/css/style.css?v=3" rel="stylesheet">
  <style>
    :root {
      --brand-primary: <?= e($settings['primary_color'] ?? '#0b3c5d') ?>;
      --brand-secondary: <?= e($settings['secondary_color'] ?? '#1d5f8a') ?>;
      --brand-accent: <?= e($settings['accent_color'] ?? '#f59e0b') ?>;
    }
  </style>
</head>
<body>

<!-- Top Bar -->
<div class="top-bar d-none d-md-block">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <?php if (!empty($settings['primary_phone'])): ?>
        <a href="tel:<?= e(preg_replace('/\s+/', '', $settings['primary_phone'])) ?>">
          <i class="bi bi-telephone-fill text-warning me-1"></i> <?= e($settings['primary_phone']) ?>
        </a>
      <?php endif; ?>
      <?php if (!empty($settings['primary_email'])): ?>
        <a href="mailto:<?= e($settings['primary_email']) ?>">
          <i class="bi bi-envelope-fill text-warning me-1"></i> <?= e($settings['primary_email']) ?>
        </a>
      <?php endif; ?>
      <?php if (!empty($settings['timing_short'])): ?>
        <span><i class="bi bi-clock-fill text-warning me-1"></i> <?= e($settings['timing_short']) ?></span>
      <?php endif; ?>
    </div>
    <div class="social-links">
      <?php if (!empty($settings['facebook_url'])): ?><a href="<?= e($settings['facebook_url']) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a><?php endif; ?>
      <?php if (!empty($settings['instagram_url'])): ?><a href="<?= e($settings['instagram_url']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
      <?php if (!empty($settings['linkedin_url'])): ?><a href="<?= e($settings['linkedin_url']) ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a><?php endif; ?>
      <?php if (!empty($settings['youtube_url'])): ?><a href="<?= e($settings['youtube_url']) ?>" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a><?php endif; ?>
      <?php if (!empty($settings['twitter_url'])): ?><a href="<?= e($settings['twitter_url']) ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a><?php endif; ?>
    </div>
  </div>
</div>

<!-- Sticky Navbar -->
<nav class="navbar navbar-expand-lg site-navbar sticky-top">
  <div class="container-fluid px-3 px-lg-4 px-xxl-5">
    <a class="navbar-brand d-flex align-items-center me-lg-3" href="<?= BASE_URL ?>/">
      <img src="<?= e(mediaUrl($settings['logo'] ?? 'assets/images/placeholders/logo.svg')) ?>"
           alt="<?= imgAlt($settings['logo_alt'] ?? '', $companyName) ?>">
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
        <?php foreach ($menuTree as $menuItem):
          $itemUrlLower = strtolower(trim($menuItem['url']));
          $isServicesMenu = ($itemUrlLower === 'services' || $itemUrlLower === 'products' || stripos($menuItem['title'], 'Service') !== false || stripos($menuItem['title'], 'Product') !== false);
          $hasChildren = !empty($menuItem['children']) || ($isServicesMenu && !empty($navCategories));
          $iconCls = navIcon($menuItem);
        ?>
          <?php if ($isServicesMenu && !empty($navCategories)): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= isNavItemActive($menuItem, $currentUri) ? 'active' : '' ?>" href="<?= e(siteUrl('services')) ?>" aria-expanded="false">
                <i class="bi <?= e($iconCls) ?> nav-icon"></i><span><?= e($menuItem['title']) ?></span>
              </a>
              <ul class="dropdown-menu">
                <li><a class="dropdown-item fw-semibold" href="<?= e(siteUrl('services')) ?>">All Products &amp; Services</a></li>
                <li><hr class="dropdown-divider"></li>
                <?php foreach ($navCategories as $navCat):
                  $subCats = $navSubCatsByCat[$navCat['id']] ?? [];
                  $hasCatKids = !empty($subCats);
                ?>
                  <li class="<?= $hasCatKids ? 'dropdown-submenu' : '' ?>">
                    <a class="dropdown-item <?= $hasCatKids ? 'dropdown-toggle' : '' ?>" href="<?= e(siteUrl('services/' . urlencode($navCat['slug']))) ?>">
                      <?= e($navCat['name']) ?>
                    </a>
                    <?php if ($hasCatKids): ?>
                      <ul class="dropdown-menu" style="max-height:420px;overflow-y:auto;">
                        <?php foreach ($subCats as $navSc): ?>
                          <li>
                            <a class="dropdown-item" href="<?= e(siteUrl('services/' . urlencode($navCat['slug']) . '/' . urlencode($navSc['slug']))) ?>">
                              <?= e($navSc['name']) ?>
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php elseif ($hasChildren): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= isNavItemActive($menuItem, $currentUri) ? 'active' : '' ?>" href="<?= e(siteUrl($menuItem['url'])) ?>" aria-expanded="false">
                <i class="bi <?= e($iconCls) ?> nav-icon"></i><span><?= e($menuItem['title']) ?></span>
              </a>
              <ul class="dropdown-menu">
                <?php foreach ($menuItem['children'] as $menuChild): ?>
                  <li>
                    <a class="dropdown-item" href="<?= e(siteUrl($menuChild['url'])) ?>" target="<?= e($menuChild['target'] ?? '_self') ?>">
                      <?= e($menuChild['title']) ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link <?= isNavItemActive($menuItem, $currentUri) ? 'active' : '' ?>" href="<?= e(siteUrl($menuItem['url'])) ?>" target="<?= e($menuItem['target'] ?? '_self') ?>">
                <i class="bi <?= e($iconCls) ?> nav-icon"></i><span><?= e($menuItem['title']) ?></span>
              </a>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>

      <div class="d-flex align-items-center flex-shrink-0 mt-2 mt-lg-0">
        <button type="button" class="btn btn-quote" data-bs-toggle="modal" data-bs-target="#getQuoteModal" data-quote-product="">
          <i class="bi bi-chat-square-quote"></i> <?= e($settings['quote_btn_text'] ?? 'Get Quote') ?>
        </button>
      </div>
    </div>
  </div>
</nav>
