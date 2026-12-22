<?php
$pageTitle = 'Popup Banner';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('popups', 'popups.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM popups WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_popup'])) {
    requireCsrf();
    $title    = trim($_POST['title'] ?? '');
    $rawHtml  = $_POST['content'] ?? '';
    $btnText  = trim($_POST['button_text'] ?? 'Get Quote');
    $btnLink  = trim($_POST['button_link'] ?? 'contact-us');
    $start    = trim($_POST['start_date'] ?? '') ?: null;
    $end      = trim($_POST['end_date'] ?? '') ?: null;
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $hasNewImg = !empty($_FILES['image']['name']);
    $imgRes = ['error' => null, 'path' => $editRow['image'] ?? null, 'alt' => trim($_POST['image_alt'] ?? '')];
    if ($hasNewImg || !empty($editRow['image'])) {
        $imgRes = processImageField('image', 'image_alt', 'popup', $editRow['image'] ?? null, false);
    }

    if ($title === '') {
        $error = 'Popup Title is required.';
    } elseif (!ckeImagesHaveAlt($rawHtml)) {
        $error = 'Every image inside CKEditor content must have Alt Text.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanHtml = sanitizeHtml($rawHtml);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE popups SET title=:t, image=:img, image_alt=:alt, content=:c, button_text=:bt, button_link=:bl, start_date=:sd, end_date=:ed, is_active=:act WHERE id=:id');
            $stmt->execute([':t' => $title, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'] ?: $title, ':c' => $cleanHtml, ':bt' => $btnText, ':bl' => $btnLink, ':sd' => $start, ':ed' => $end, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Popup updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO popups (title, image, image_alt, content, button_text, button_link, start_date, end_date, is_active) VALUES (:t, :img, :alt, :c, :bt, :bl, :sd, :ed, :act)');
            $stmt->execute([':t' => $title, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'] ?: $title, ':c' => $cleanHtml, ':bt' => $btnText, ':bl' => $btnLink, ':sd' => $start, ':ed' => $end, ':act' => $isActive]);
            setFlash('success', 'Popup added.');
        }
        redirect(ADMIN_URL . '/popups.php');
    }
}

$rows = $pdo->query('SELECT * FROM popups ORDER BY id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Popup' : 'Add Popup' ?></h6>
      <a href="<?= ADMIN_URL ?>/popups.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_popup" value="1">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Popup Title *</label><input type="text" name="title" class="form-control" value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required></div>
          <div class="col-md-2"><label class="form-label fw-semibold">Start Date</label><input type="date" name="start_date" class="form-control" value="<?= e($_POST['start_date'] ?? $editRow['start_date'] ?? '') ?>"></div>
          <div class="col-md-2"><label class="form-label fw-semibold">End Date</label><input type="date" name="end_date" class="form-control" value="<?= e($_POST['end_date'] ?? $editRow['end_date'] ?? '') ?>"></div>
          <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_popup']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">On / Active</label></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Popup Image</label><input type="file" name="image" class="form-control" accept="image/*"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Image Alt Text</label><input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Button Text</label><input type="text" name="button_text" class="form-control" value="<?= e($_POST['button_text'] ?? $editRow['button_text'] ?? 'Get Quote') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Button Link</label><input type="text" name="button_link" class="form-control" value="<?= e($_POST['button_link'] ?? $editRow['button_link'] ?? 'contact-us') ?>"></div>
          <div class="col-12"><label class="form-label fw-semibold">Message Text (CKEditor 5)</label><textarea name="content" class="form-control ckeditor" rows="5"><?= e($_POST['content'] ?? $editRow['content'] ?? '') ?></textarea></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Popup</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Admin-Controlled Popups (Shown Once Per Session)</h6>
      <a href="<?= ADMIN_URL ?>/popups.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Popup</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Image</th><th>Title</th><th>Schedule</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php if ($r['image']): ?><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['title']) ?>" class="table-thumb"><?php endif; ?></td>
              <td class="fw-semibold"><?= e($r['title']) ?></td>
              <td class="small text-muted"><?= e($r['start_date'] ?: 'Anytime') ?> &rarr; <?= e($r['end_date'] ?: 'No End') ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/popups.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
