<?php
$pageTitle = 'Cover Slider';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('cover_sliders', 'sliders.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM cover_sliders WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
    if (!$editRow) {
        setFlash('danger', 'Slide not found.');
        redirect(ADMIN_URL . '/sliders.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_slider'])) {
    requireCsrf();
    $heading   = trim($_POST['heading'] ?? '');
    $subheading = trim($_POST['subheading'] ?? '');
    $btn1Text  = trim($_POST['btn1_text'] ?? 'Know More');
    $btn1Link  = trim($_POST['btn1_link'] ?? 'about-us');
    $btn2Text  = trim($_POST['btn2_text'] ?? 'Contact Us');
    $btn2Link  = trim($_POST['btn2_link'] ?? 'contact-us');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'sliders', $editRow['image'] ?? null, $editRow === null);

    if ($heading === '') {
        $error = 'Heading is required.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE cover_sliders SET heading=:h, subheading=:sh, image=:img, image_alt=:alt, btn1_text=:b1t, btn1_link=:b1l, btn2_text=:b2t, btn2_link=:b2l, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([
                ':h' => $heading, ':sh' => $subheading, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'],
                ':b1t' => $btn1Text, ':b1l' => $btn1Link, ':b2t' => $btn2Text, ':b2l' => $btn2Link,
                ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']
            ]);
            setFlash('success', 'Slide updated successfully.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO cover_sliders (heading, subheading, image, image_alt, btn1_text, btn1_link, btn2_text, btn2_link, sort_order, is_active) VALUES (:h, :sh, :img, :alt, :b1t, :b1l, :b2t, :b2l, :so, :act)');
            $stmt->execute([
                ':h' => $heading, ':sh' => $subheading, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'],
                ':b1t' => $btn1Text, ':b1l' => $btn1Link, ':b2t' => $btn2Text, ':b2l' => $btn2Link,
                ':so' => $sortOrder, ':act' => $isActive
            ]);
            setFlash('success', 'Slide added successfully.');
        }
        redirect(ADMIN_URL . '/sliders.php');
    }
}

$rows = $pdo->query('SELECT * FROM cover_sliders ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Slide' : 'Add New Slide' ?></h6>
      <a href="<?= ADMIN_URL ?>/sliders.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_slider" value="1">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label fw-semibold">Heading *</label>
            <input type="text" name="heading" class="form-control" value="<?= e($_POST['heading'] ?? $editRow['heading'] ?? '') ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_slider']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Subheading</label>
            <input type="text" name="subheading" class="form-control" value="<?= e($_POST['subheading'] ?? $editRow['subheading'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Slide Image <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['image'])): ?>
              <img src="<?= e(mediaUrl($editRow['image'])) ?>" alt="<?= e($editRow['image_alt']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Image Alt Text * <small class="text-muted">(Mandatory)</small></label>
            <input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Button 1 Text</label>
            <input type="text" name="btn1_text" class="form-control" value="<?= e($_POST['btn1_text'] ?? $editRow['btn1_text'] ?? 'Know More') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Button 1 Link</label>
            <input type="text" name="btn1_link" class="form-control" value="<?= e($_POST['btn1_link'] ?? $editRow['btn1_link'] ?? 'about-us') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Button 2 Text</label>
            <input type="text" name="btn2_text" class="form-control" value="<?= e($_POST['btn2_text'] ?? $editRow['btn2_text'] ?? 'Contact Us') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Button 2 Link</label>
            <input type="text" name="btn2_link" class="form-control" value="<?= e($_POST['btn2_link'] ?? $editRow['btn2_link'] ?? 'contact-us') ?>">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Slide</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Cover Slider Slides</h6>
      <a href="<?= ADMIN_URL ?>/sliders.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Slide</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Order</th>
            <th>Image</th>
            <th>Heading</th>
            <th>Alt Text</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['heading']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['heading']) ?></td>
              <td class="small text-muted"><?= e($r['image_alt']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/sliders.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No slides found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
