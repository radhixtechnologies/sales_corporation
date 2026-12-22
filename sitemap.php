<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');
$pdo = getDB();
$base = rtrim(BASE_URL, '/');

$urls = [
    $base . '/',
    $base . '/services',
    $base . '/director-message',
    $base . '/products',
    $base . '/projects',
    $base . '/clients',
    $base . '/photo-gallery',
    $base . '/video-gallery',
    $base . '/companies-tie-up',
    $base . '/locations',
    $base . '/faqs',
    $base . '/blogs',
    $base . '/contact-us',
];

foreach ($pdo->query('SELECT slug FROM pages WHERE is_active = 1')->fetchAll() as $r) {
    $urls[] = $base . '/' . $r['slug'];
}
foreach ($pdo->query('SELECT slug FROM categories WHERE is_active = 1')->fetchAll() as $r) {
    $urls[] = $base . '/services/' . $r['slug'];
}
foreach ($pdo->query('SELECT sc.slug, c.slug AS cat_slug FROM sub_categories sc INNER JOIN categories c ON c.id = sc.category_id WHERE sc.is_active = 1 AND c.is_active = 1')->fetchAll() as $r) {
    $urls[] = $base . '/services/' . $r['cat_slug'] . '/' . $r['slug'];
}
foreach ($pdo->query('SELECT slug FROM products WHERE is_active = 1')->fetchAll() as $r) {
    $urls[] = $base . '/product/' . $r['slug'];
}
foreach ($pdo->query('SELECT slug FROM projects WHERE is_active = 1')->fetchAll() as $r) {
    $urls[] = $base . '/project/' . $r['slug'];
}
foreach ($pdo->query('SELECT slug FROM blogs WHERE is_active = 1')->fetchAll() as $r) {
    $urls[] = $base . '/blog/' . $r['slug'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (array_unique($urls) as $u) {
    echo "  <url><loc>" . htmlspecialchars($u, ENT_XML1, 'UTF-8') . "</loc><changefreq>weekly</changefreq></url>\n";
}
echo '</urlset>';
