<?php
$pageTitle = 'Photo Gallery';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

$pdo = getDB();
$tab = $_GET['tab'] ?? 'photos';
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$error = '';

if ($tab === 'albums') {
    handleStandardToggleAndDelete('photo_albums', 'photo-gallery.php?tab=albums', ['cover_image']);
} else {
    handleStandardToggleAndDelete('photo_gallery', 'photo-gallery.php?tab=photos', ['image']);
}

$albums = $pdo->query('SELECT * FROM photo_albums ORDER BY sort_order ASC, id DESC')->fetchAll();
$editRow = null;

if ($action === 'edit' && $id > 0) {
    $tbl = $tab === 'albums' ? 'photo_albums' : 'photo_gallery';
    $stmt = $pdo->prepare("SELECT * FROM `$tbl` WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_album'])) {
    requireCsrf();
    $title = trim($_POST['title'] ?? '');
    $slug  = slugify(trim($_POST['slug'] ?? '') ?: $title);
    $desc  = trim($_POST['description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;
    $imgRes = processImageField('cover_image', 'cover_alt', 'gallery', $editRow['cover_image'] ?? null, $editRow === null);

    if ($title === '') {
        $error = 'Album Title is required.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE photo_albums SET title=:t, slug=:s, cover_image=:img, cover_alt=:alt, description=:d, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':t' => $title, ':s' => $slug, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':d' => $desc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Album updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO photo_albums (title, slug, cover_image, cover_alt, description, sort_order, is_active) VALUES (:t, :s, :img, :alt, :d, :so, :act)');
            $stmt->execute([':t' => $title, ':s' => $slug, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':d' => $desc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Album created.');
        }
        redirect(ADMIN_URL . '/photo-gallery.php?tab=albums');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_photo'])) {
    requireCsrf();
    $albumId   = (int) ($_POST['album_id'] ?? 0);
    $title     = trim($_POST['title'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;
    $imgRes = processImageField('image', 'image_alt', 'gallery', $editRow['image'] ?? null, $editRow === null);

    if ($albumId <= 0 || $title === '') {
        $error = 'Album and Photo Title are required.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE photo_gallery SET album_id=:aid, title=:t, image=:img, image_alt=:alt, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':aid' => $albumId, ':t' => $title, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Photo updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO photo_gallery (album_id, title, image, image_alt, sort_order, is_active) VALUES (:aid, :t, :img, :alt, :so, :act)');
            $stmt->execute([':aid' => $albumId, ':t' => $title, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Photo added.');
        }
        redirect(ADMIN_URL . '/photo-gallery.php?tab=photos');
    }
}

$photos = $pdo->query('SELECT g.*, a.title AS album_title FROM photo_gallery g LEFT JOIN photo_albums a ON a.id = g.album_id ORDER BY g.sort_order ASC, g.id DESC')->fetchAll();
?>

<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'photos' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/photo-gallery.php?tab=photos">Photos</a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'albums' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/photo-gallery.php?tab=albums">Albums</a></li>
</ul>

<?php if ($tab === 'albums'): ?>
  <?php if ($action === 'add' || $editRow): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Album' : 'Add Photo Album' ?></h6>
        <a href="<?= ADMIN_URL ?>/photo-gallery.php?tab=albums" class="btn btn-sm btn-outline-secondary">Back</a>
      </div>
      <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="save_album" value="1">
          <div class="row g-3">
            <div class="col-md-5"><label class="form-label fw-semibold">Album Title *</label><input type="text" name="title" class="form-control" data-slug-source value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Slug *</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($_POST['slug'] ?? $editRow['slug'] ?? '') ?>" required></div>
            <div class="col-md-1"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
            <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_album']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
            <div class="col-12"><label class="form-label fw-semibold">Description</label><input type="text" name="description" class="form-control" value="<?= e($_POST['description'] ?? $editRow['description'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Cover Image <?= $editRow ? '' : '*' ?></label><input type="file" name="cover_image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Cover Alt Text *</label><input type="text" name="cover_alt" class="form-control" value="<?= e($_POST['cover_alt'] ?? $editRow['cover_alt'] ?? '') ?>" required></div>
            <div class="col-12"><button type="submit" class="btn btn-primary">Save Album</button></div>
          </div>
        </form>
      </div>
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-bold">Photo Albums</h6>
        <a href="<?= ADMIN_URL ?>/photo-gallery.php?tab=albums&action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Album</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr><th>Order</th><th>Cover</th><th>Title</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($albums as $r): ?>
              <tr>
                <td><?= (int) $r['sort_order'] ?></td>
                <td><img src="<?= e(mediaUrl($r['cover_image'])) ?>" alt="<?= imgAlt($r['cover_alt'], $r['title']) ?>" class="table-thumb"></td>
                <td class="fw-semibold"><?= e($r['title']) ?></td>
                <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
                <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/photo-gallery.php?tab=albums&action=edit&id=' . $r['id']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
<?php else: ?>
  <?php if ($action === 'add' || $editRow): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Photo' : 'Add Photo' ?></h6>
        <a href="<?= ADMIN_URL ?>/photo-gallery.php?tab=photos" class="btn btn-sm btn-outline-secondary">Back</a>
      </div>
      <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="save_photo" value="1">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Album *</label>
              <select name="album_id" class="form-select" required>
                <option value="">-- Select Album --</option>
                <?php foreach ($albums as $a): ?>
                  <option value="<?= (int) $a['id'] ?>" <?= ((int) ($_POST['album_id'] ?? $editRow['album_id'] ?? 0) === (int) $a['id']) ? 'selected' : '' ?>><?= e($a['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5"><label class="form-label fw-semibold">Photo Title *</label><input type="text" name="title" class="form-control" value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required></div>
            <div class="col-md-1"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
            <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_photo']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Photo <?= $editRow ? '' : '*' ?></label><input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Image Alt Text *</label><input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required></div>
            <div class="col-12"><button type="submit" class="btn btn-primary">Save Photo</button></div>
          </div>
        </form>
      </div>
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-bold">Gallery Photos</h6>
        <a href="<?= ADMIN_URL ?>/photo-gallery.php?tab=photos&action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Photo</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr><th>Order</th><th>Image</th><th>Title</th><th>Album</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($photos as $r): ?>
              <tr>
                <td><?= (int) $r['sort_order'] ?></td>
                <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['title']) ?>" class="table-thumb"></td>
                <td class="fw-semibold"><?= e($r['title']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($r['album_title'] ?? '-') ?></span></td>
                <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
                <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/photo-gallery.php?tab=photos&action=edit&id=' . $r['id']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
