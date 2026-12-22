<?php
/**
 * Vercel Serverless Entrypoint (vercel-php)
 */

$root = dirname(__DIR__);
chdir($root);

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$trimmed = trim($uri, '/');

// Handle /admin and /admin/*.php
if ($trimmed === 'admin') {
    require $root . '/admin/index.php';
    exit;
}

if (str_starts_with($trimmed, 'admin/') && str_ends_with($trimmed, '.php')) {
    $target = realpath($root . '/' . $trimmed);
    $adminRoot = realpath($root . '/admin');
    if ($target && $adminRoot && str_starts_with($target, $adminRoot) && is_file($target)) {
        require $target;
        exit;
    }
    http_response_code(404);
    exit('404 Not Found');
}

// Handle root PHP endpoints like submit-enquiry.php or sitemap.php
if (in_array($trimmed, ['submit-enquiry.php', 'sitemap.php'], true)) {
    require $root . '/' . $trimmed;
    exit;
}

// Delegate all SEO-friendly frontend routes to router.php
require $root . '/router.php';
