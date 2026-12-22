<?php
$pageTitle = 'Why Choose Us Cards';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('why_choose_us', 'why-choose-us.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM why_choose_us WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_wcu'])) {
    requireCsrf();
    $title     = trim($_POST['title'] ?? '');
    $desc      = trim($_POST['short_description'] ?? '');
    $iconClass = trim($_POST['icon_class'] ?? 'bi bi-shield-check');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'pages', $editRow['image'] ?? null, $editRow === null);

    if ($title === '' || $desc === '') {
        $error = 'Title and Short Description are required.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE why_choose_us SET title=:t, short_description=:d, image=:img, image_alt=:alt, icon_class=:ic, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':t' => $title, ':d' => $desc, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':ic' => $iconClass, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Card updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO why_choose_us (title, short_description, image, image_alt, icon_class, sort_order, is_active) VALUES (:t, :d, :img, :alt, :ic, :so, :act)');
            $stmt->execute([':t' => $title, ':d' => $desc, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':ic' => $iconClass, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Card added.');
        }
        redirect(ADMIN_URL . '/why-choose-us.php');
    }
}

$rows = $pdo->query('SELECT * FROM why_choose_us ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Card' : 'Add Why Choose Us Card' ?></h6>
      <a href="<?= ADMIN_URL ?>/why-choose-us.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_wcu" value="1">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold">Title *</label>
            <input type="text" name="title" class="form-control" value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Bootstrap Icon Class</label>
            <input type="text" name="icon_class" class="form-control" value="<?= e($_POST['icon_class'] ?? $editRow['icon_class'] ?? 'bi bi-shield-check') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_wcu']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Short Description *</label>
            <textarea name="short_description" class="form-control" rows="3" required><?= e($_POST['short_description'] ?? $editRow['short_description'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Card Image <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['image'])): ?>
              <img src="<?= e(mediaUrl($editRow['image'])) ?>" alt="<?= imgAlt($editRow['image_alt'], $editRow['title']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Image Alt Text *</label>
            <input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required>
          </div>
          <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Card</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Why Choose Us Cards</h6>
      <a href="<?= ADMIN_URL ?>/why-choose-us.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Card</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Image</th><th>Title</th><th>Alt Text</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['title']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['title']) ?></td>
              <td class="small text-muted"><?= e($r['image_alt']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/why-choose-us.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
