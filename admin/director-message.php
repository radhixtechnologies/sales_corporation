<?php
$pageTitle = 'Director Message';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('director_messages', 'director-message.php', ['photo']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM director_messages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_director'])) {
    requireCsrf();
    $name        = trim($_POST['director_name'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $quote       = trim($_POST['quote'] ?? '');
    $rawHtml     = $_POST['message'] ?? '';
    $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('photo', 'photo_alt', 'pages', $editRow['photo'] ?? null, $editRow === null);

    if ($name === '' || $designation === '') {
        $error = 'Director Name and Designation are required.';
    } elseif (!ckeImagesHaveAlt($rawHtml)) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanHtml = sanitizeHtml($rawHtml);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE director_messages SET director_name=:n, designation=:d, quote=:q, message=:m, photo=:p, photo_alt=:pa, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':n' => $name, ':d' => $designation, ':q' => $quote, ':m' => $cleanHtml, ':p' => $imgRes['path'], ':pa' => $imgRes['alt'], ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Director message updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO director_messages (director_name, designation, quote, message, photo, photo_alt, sort_order, is_active) VALUES (:n, :d, :q, :m, :p, :pa, :so, :act)');
            $stmt->execute([':n' => $name, ':d' => $designation, ':q' => $quote, ':m' => $cleanHtml, ':p' => $imgRes['path'], ':pa' => $imgRes['alt'], ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Director message added.');
        }
        redirect(ADMIN_URL . '/director-message.php');
    }
}

$rows = $pdo->query('SELECT * FROM director_messages ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Director Message' : 'Add Director Message' ?></h6>
      <a href="<?= ADMIN_URL ?>/director-message.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_director" value="1">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Director Name *</label>
            <input type="text" name="director_name" class="form-control" value="<?= e($_POST['director_name'] ?? $editRow['director_name'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Designation *</label>
            <input type="text" name="designation" class="form-control" value="<?= e($_POST['designation'] ?? $editRow['designation'] ?? '') ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_director']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Highlight Quote</label>
            <input type="text" name="quote" class="form-control" value="<?= e($_POST['quote'] ?? $editRow['quote'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Director Photo <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="photo" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['photo'])): ?>
              <img src="<?= e(mediaUrl($editRow['photo'])) ?>" alt="<?= imgAlt($editRow['photo_alt'], $editRow['director_name']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Photo Alt Text *</label>
            <input type="text" name="photo_alt" class="form-control" value="<?= e($_POST['photo_alt'] ?? $editRow['photo_alt'] ?? '') ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Message (CKEditor 5) *</label>
            <textarea name="message" class="form-control ckeditor" rows="8"><?= e($_POST['message'] ?? $editRow['message'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Message</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Director Messages</h6>
      <a href="<?= ADMIN_URL ?>/director-message.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Director Message</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Photo</th><th>Name</th><th>Designation</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['photo'])) ?>" alt="<?= imgAlt($r['photo_alt'], $r['director_name']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['director_name']) ?></td>
              <td><?= e($r['designation']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/director-message.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
