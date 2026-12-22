<?php
/**
 * Router for PHP built-in development server (php -S localhost:8000 router.php)
 * Mirrors .htaccess rewrite rules for local testing without Apache.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$filePath = __DIR__ . $uri;

// Serve static files & existing PHP files directly
if ($uri !== '/' && is_file($filePath)) {
    return false;
}

$trimmed = trim($uri, '/');

if ($trimmed === '' || $trimmed === 'index.php') {
    require __DIR__ . '/index.php';
    return true;
}
if ($trimmed === 'sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    return true;
}

$directRoutes = [
    'services'          => 'services.php',
    'director-message'  => 'director-message.php',
    'products'          => 'products.php',
    'projects'          => 'projects.php',
    'clients'           => 'clients.php',
    'photo-gallery'     => 'photo-gallery.php',
    'video-gallery'     => 'video-gallery.php',
    'companies-tie-up'  => 'companies-tie-up.php',
    'locations'         => 'locations.php',
    'faqs'              => 'faqs.php',
    'blogs'             => 'blogs.php',
    'contact-us'        => 'contact-us.php',
];

if (isset($directRoutes[$trimmed])) {
    require __DIR__ . '/' . $directRoutes[$trimmed];
    return true;
}

if (preg_match('#^services/([a-zA-Z0-9-]+)/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['category'] = $m[1];
    $_GET['slug'] = $m[2];
    require __DIR__ . '/sub-category.php';
    return true;
}
if (preg_match('#^services/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/category.php';
    return true;
}

if (preg_match('#^product/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/product-detail.php';
    return true;
}
if (preg_match('#^project/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/project-detail.php';
    return true;
}
if (preg_match('#^blog/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/blog-detail.php';
    return true;
}

if (preg_match('#^([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/page.php';
    return true;
}

http_response_code(404);
echo '404 Not Found';
