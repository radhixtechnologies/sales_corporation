<?php
/**
 * Application Configuration
 */

if (PHP_SAPI !== 'cli' && extension_loaded('zlib') && !ini_get('zlib.output_compression')
    && (!function_exists('apache_get_modules') || !in_array('mod_deflate', apache_get_modules(), true))) {
    ini_set('zlib.output_compression', '4096');
}

if (!ob_get_level()) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

define('APP_NAME', 'Horizon TradeLink Solutions');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB for images
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024); // 50 MB for videos

define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
    'image/svg+xml' => 'svg',
]);

define('ALLOWED_VIDEO_TYPES', [
    'video/mp4'  => 'mp4',
    'video/webm' => 'webm',
]);

/**
 * Auto-detect base URL so the site works both in XAMPP subfolder (/trader)
 * and on a cPanel root domain (https://yourdomain.com).
 */
function detectBaseUrl(): string
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        ? 'https' : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(ROOT_PATH) ?: '');

    $basePath = '';
    if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
        $basePath = substr($appRoot, strlen($docRoot));
    }
    $basePath = rtrim($basePath, '/');

    return $protocol . '://' . $host . $basePath;
}

define('BASE_URL', detectBaseUrl());
define('ADMIN_URL', BASE_URL . '/admin');
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

date_default_timezone_set('Asia/Kolkata');
