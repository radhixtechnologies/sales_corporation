<?php
/**
 * Secure File Upload Helpers
 */

require_once __DIR__ . '/../config/app.php';

/**
 * Upload an image into /uploads/{folder}/ with MIME & size validation.
 * Returns ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function handleImageUpload(array $file, string $folder): array
{
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'path' => null, 'error' => 'No file uploaded.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'Upload failed with error code ' . $file['error']];
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'path' => null, 'error' => 'Image exceeds maximum allowed size of 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
        return ['success' => false, 'path' => null, 'error' => 'Invalid image format. Allowed: JPG, PNG, WebP, GIF, SVG.'];
    }

    $ext = ALLOWED_IMAGE_TYPES[$mime];
    $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeFolder;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $filename = bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
    $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'path' => null, 'error' => 'Failed to save uploaded file.'];
    }

    return [
        'success' => true,
        'path'    => 'uploads/' . $safeFolder . '/' . $filename,
        'error'   => null,
    ];
}

/**
 * Upload a video into /uploads/videos/
 */
function handleVideoUpload(array $file): array
{
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'path' => null, 'error' => 'No video uploaded.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'Video upload error code ' . $file['error']];
    }

    if (($file['size'] ?? 0) > MAX_VIDEO_SIZE) {
        return ['success' => false, 'path' => null, 'error' => 'Video exceeds maximum allowed size of 50 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset(ALLOWED_VIDEO_TYPES[$mime])) {
        return ['success' => false, 'path' => null, 'error' => 'Invalid video format. Allowed: MP4, WebM.'];
    }

    $ext = ALLOWED_VIDEO_TYPES[$mime];
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'videos';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $filename = bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
    $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'path' => null, 'error' => 'Failed to save video file.'];
    }

    return [
        'success' => true,
        'path'    => 'uploads/videos/' . $filename,
        'error'   => null,
    ];
}

/**
 * Upload a PDF datasheet into /uploads/datasheets/
 */
function handlePdfUpload(array $file): array
{
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'path' => null, 'error' => 'No PDF uploaded.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'PDF upload error code ' . $file['error']];
    }
    if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
        return ['success' => false, 'path' => null, 'error' => 'PDF exceeds maximum allowed size of 10 MB.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return ['success' => false, 'path' => null, 'error' => 'Invalid file format. Only PDF files are allowed.'];
    }
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'datasheets';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $filename = bin2hex(random_bytes(8)) . '_' . time() . '.pdf';
    $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'path' => null, 'error' => 'Failed to save PDF file.'];
    }
    return ['success' => true, 'path' => 'uploads/datasheets/' . $filename, 'error' => null];
}

/**
 * Safely delete an uploaded file (never deletes placeholder assets)
 */
function deleteUploadedFile(?string $relativePath): void
{
    $relativePath = trim((string) $relativePath);
    if ($relativePath === '' || !str_starts_with($relativePath, 'uploads/')) {
        return;
    }
    $full = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($full)) {
        @unlink($full);
    }
}
