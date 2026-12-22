<?php
/**
 * Shared Admin CRUD Helpers
 */

function handleStandardToggleAndDelete(string $table, string $redirectFile, array $imageColumns = []): void
{
    $pdo = getDB();
    $allowedTables = [
        'cover_sliders', 'pages', 'director_messages', 'why_choose_us',
        'categories', 'sub_categories', 'products', 'projects', 'clients',
        'company_tieups', 'photo_albums', 'photo_gallery', 'video_gallery',
        'faqs', 'blogs', 'locations', 'contact_addresses', 'timings', 'popups', 'menus'
    ];
    if (!in_array($table, $allowedTables, true)) {
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
        requireCsrf();
        $id = (int) $_POST['toggle_id'];
        $stmt = $pdo->prepare("UPDATE `$table` SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id");
        $stmt->execute([':id' => $id]);
        setFlash('success', 'Status updated.');
        redirect(ADMIN_URL . '/' . $redirectFile);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
        requireCsrf();
        $id = (int) $_POST['delete_id'];
        if (!empty($imageColumns)) {
            $cols = implode(', ', array_map(fn($c) => "`$c`", $imageColumns));
            $sel = $pdo->prepare("SELECT $cols FROM `$table` WHERE id = :id");
            $sel->execute([':id' => $id]);
            $row = $sel->fetch();
            if ($row) {
                foreach ($imageColumns as $col) {
                    deleteUploadedFile($row[$col] ?? '');
                }
            }
        }
        $del = $pdo->prepare("DELETE FROM `$table` WHERE id = :id");
        $del->execute([':id' => $id]);
        setFlash('success', 'Record deleted.');
        redirect(ADMIN_URL . '/' . $redirectFile);
    }
}

/**
 * Process optional/required image upload + mandatory Alt Text
 */
function processImageField(string $fileKey, string $altPostKey, string $uploadSubdir, ?string $existingPath = null, bool $requireImageOnCreate = false): array
{
    $alt = trim($_POST[$altPostKey] ?? '');
    $hasNewFile = !empty($_FILES[$fileKey]['name']) && ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($requireImageOnCreate && !$existingPath && !$hasNewFile) {
        return ['error' => 'Please upload an image.', 'path' => $existingPath, 'alt' => $alt];
    }

    if ($hasNewFile && $alt === '') {
        return ['error' => 'Alt Text is required whenever an image is uploaded.', 'path' => $existingPath, 'alt' => $alt];
    }

    if (($hasNewFile || $existingPath) && $alt === '') {
        return ['error' => 'Image Alt Text is required.', 'path' => $existingPath, 'alt' => $alt];
    }

    $finalPath = $existingPath;
    if ($hasNewFile) {
        $up = handleImageUpload($_FILES[$fileKey], $uploadSubdir);
        if (!$up['success']) {
            return ['error' => $up['error'], 'path' => $existingPath, 'alt' => $alt];
        }
        if ($existingPath) {
            deleteUploadedFile($existingPath);
        }
        $finalPath = $up['path'];
    }

    return ['error' => null, 'path' => $finalPath, 'alt' => $alt];
}

function renderStatusBadge(int $active): string
{
    return $active
        ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>'
        : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>';
}

function renderActionButtons(int $id, int $isActive, string $editUrl): string
{
    $csrf = csrfField();
    $toggleIcon = $isActive ? 'bi-eye-slash' : 'bi-eye';
    $toggleTitle = $isActive ? 'Deactivate' : 'Activate';
    return '
    <div class="d-inline-flex gap-1">
      <a href="' . e($editUrl) . '" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline">
        ' . $csrf . '
        <input type="hidden" name="toggle_id" value="' . $id . '">
        <button type="submit" class="btn btn-sm btn-outline-secondary" title="' . $toggleTitle . '"><i class="bi ' . $toggleIcon . '"></i></button>
      </form>
      <form method="post" class="d-inline" onsubmit="return confirm(\'Are you sure you want to delete this item?\');">
        ' . $csrf . '
        <input type="hidden" name="delete_id" value="' . $id . '">
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
      </form>
    </div>';
}
