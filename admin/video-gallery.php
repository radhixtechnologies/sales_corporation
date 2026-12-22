<?php
$pageTitle = 'Video Gallery';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('video_gallery', 'video-gallery.php', ['thumbnail', 'video_file']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM video_gallery WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_video'])) {
    requireCsrf();
    $title     = trim($_POST['title'] ?? '');
    $videoType = ($_POST['video_type'] ?? 'youtube') === 'upload' ? 'upload' : 'youtube';
    $youtube   = trim($_POST['youtube_url'] ?? '');
    $desc      = trim($_POST['description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $thumbRes = processImageField('thumbnail', 'thumbnail_alt', 'gallery', $editRow['thumbnail'] ?? null, $editRow === null);
    $videoFile = $editRow['video_file'] ?? null;

    if ($videoType === 'upload' && !empty($_FILES['video_file']['name'])) {
        $vup = handleVideoUpload($_FILES['video_file']);
        if (!$vup['success']) {
            $error = $vup['error'];
        } else {
            if ($videoFile) {
                deleteUploadedFile($videoFile);
            }
            $videoFile = $vup['path'];
        }
    }

    if ($error === '' && $title === '') {
        $error = 'Video Title is required.';
    } elseif ($error === '' && $videoType === 'youtube' && $youtube === '') {
        $error = 'YouTube URL is required for YouTube videos.';
    } elseif ($error === '' && $videoType === 'upload' && empty($videoFile)) {
        $error = 'Please upload an MP4 or WebM video file.';
    } elseif ($error === '' && $thumbRes['error']) {
        $error = $thumbRes['error'];
    } elseif ($error === '') {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE video_gallery SET title=:t, video_type=:vt, youtube_url=:yt, video_file=:vf, thumbnail=:th, thumbnail_alt=:ta, description=:d, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':t' => $title, ':vt' => $videoType, ':yt' => $youtube, ':vf' => $videoFile, ':th' => $thumbRes['path'], ':ta' => $thumbRes['alt'], ':d' => $desc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Video updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO video_gallery (title, video_type, youtube_url, video_file, thumbnail, thumbnail_alt, description, sort_order, is_active) VALUES (:t, :vt, :yt, :vf, :th, :ta, :d, :so, :act)');
            $stmt->execute([':t' => $title, ':vt' => $videoType, ':yt' => $youtube, ':vf' => $videoFile, ':th' => $thumbRes['path'], ':ta' => $thumbRes['alt'], ':d' => $desc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Video added.');
        }
        redirect(ADMIN_URL . '/video-gallery.php');
    }
}

$rows = $pdo->query('SELECT * FROM video_gallery ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Video' : 'Add Video' ?></h6>
      <a href="<?= ADMIN_URL ?>/video-gallery.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_video" value="1">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Video Title *</label><input type="text" name="title" class="form-control" value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required></div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Source Type</label>
            <select name="video_type" class="form-select">
              <option value="youtube" <?= (($_POST['video_type'] ?? $editRow['video_type'] ?? 'youtube') === 'youtube') ? 'selected' : '' ?>>YouTube Link</option>
              <option value="upload" <?= (($_POST['video_type'] ?? $editRow['video_type'] ?? '') === 'upload') ? 'selected' : '' ?>>Upload MP4/WebM</option>
            </select>
          </div>
          <div class="col-md-2"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_video']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">YouTube URL</label><input type="url" name="youtube_url" class="form-control" placeholder="https://www.youtube.com/watch?v=..." value="<?= e($_POST['youtube_url'] ?? $editRow['youtube_url'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Or Upload Video (MP4/WebM, max 50MB)</label><input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Thumbnail Image <?= $editRow ? '' : '*' ?></label><input type="file" name="thumbnail" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Thumbnail Alt Text *</label><input type="text" name="thumbnail_alt" class="form-control" value="<?= e($_POST['thumbnail_alt'] ?? $editRow['thumbnail_alt'] ?? '') ?>" required></div>
          <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" class="form-control" rows="3"><?= e($_POST['description'] ?? $editRow['description'] ?? '') ?></textarea></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Video</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Video Gallery</h6>
      <a href="<?= ADMIN_URL ?>/video-gallery.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Video</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Thumbnail</th><th>Title</th><th>Type</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['thumbnail'])) ?>" alt="<?= imgAlt($r['thumbnail_alt'], $r['title']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['title']) ?></td>
              <td><span class="badge bg-info-subtle text-info"><?= e(strtoupper($r['video_type'])) ?></span></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/video-gallery.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
