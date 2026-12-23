<?php
/**
 * Shared Helper Functions
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * XSS-safe output escaping
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate URL-friendly slug
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim((string) $text, '-') ?: 'item-' . time();
}

/**
 * Safe redirect
 */
function redirect(string $url): never
{
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    }
    exit;
}

/**
 * Flash messages
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Resolve asset or uploaded file URL
 */
function mediaUrl(?string $path, string $fallback = 'assets/images/placeholders/about.svg'): string
{
    $path = trim((string) $path);
    if ($path === '') {
        $path = $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $path = ltrim($path, '/');
    if (preg_match('#^uploads/[\w-]+/[\w-]+\.jpg$#i', $path)) {
        $original = ROOT_PATH . '/' . $path;
        if (is_file($original . '.webp') && is_file($original)
            && filemtime($original . '.webp') >= filemtime($original)) {
            $path .= '.webp';
        }
    }
    return BASE_URL . '/' . $path;
}

/**
 * Mandatory alt-text helper: uses stored alt text or falls back to item title
 */
function imgAlt(?string $alt, string $fallbackTitle = 'Business Image'): string
{
    $alt = trim((string) $alt);
    if ($alt !== '') {
        return e($alt);
    }
    $fallback = trim($fallbackTitle);
    return e($fallback !== '' ? $fallback : 'Business Image');
}

/**
 * Resolve internal/external link URL
 */
function siteUrl(string $path = ''): string
{
    $path = trim($path);
    if ($path === '' || $path === '/') {
        return BASE_URL . '/';
    }
    if (preg_match('~^(https?://|mailto:|tel:|#)~i', $path)) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Format date nicely
 */
function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (empty($date)) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : $date;
}

/**
 * Fetch global site settings (cached per request)
 */
function getSiteSettings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    try {
        $pdo = getDB();
        $stmt = $pdo->query('SELECT * FROM site_settings WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();
        $settings = $row ?: [];
    } catch (Throwable $e) {
        $settings = [];
    }
    return $settings;
}

/**
 * Fetch hierarchical navigation menu tree
 */
function getMenuTree(): array
{
    try {
        $pdo = getDB();
        $stmt = $pdo->query('SELECT * FROM menus WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }

    $byId = [];
    foreach ($rows as $row) {
        $row['children'] = [];
        $byId[$row['id']] = $row;
    }

    $tree = [];
    foreach ($byId as $id => &$item) {
        if (!empty($item['parent_id']) && isset($byId[$item['parent_id']])) {
            $byId[$item['parent_id']]['children'][] = &$item;
        } else {
            $tree[] = &$item;
        }
    }
    unset($item);
    return $tree;
}

// Cache only public database rows, never rendered HTML or session data.
function publicCachePath(string $group): string
{
    $db = hash('sha256', DB_HOST . ':' . DB_PORT . '/' . DB_NAME);
    return ROOT_PATH . "/config/$db-$group.public-cache";
}

function publicRows(string $group, callable $load): array
{
    if (getDB()->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        return $load();
    }
    $file = publicCachePath($group);
    if (is_file($file) && @filemtime($file) > time() - 60) {
        $rows = json_decode((string) @file_get_contents($file), true);
        if (is_array($rows)) {
            return $rows;
        }
    }
    $rows = $load();
    $json = json_encode($rows);
    if ($json !== false && is_writable(dirname($file))) {
        @file_put_contents($file, $json, LOCK_EX);
    }
    return $rows;
}

function clearPublicCache(): void
{
    foreach (['home', 'navigation', 'footer'] as $group) {
        $file = publicCachePath($group);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
