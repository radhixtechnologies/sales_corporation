<?php
$pageTitle = 'Our Projects';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('projects', 'projects.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_project'])) {
    requireCsrf();
    $title     = trim($_POST['title'] ?? '');
    $slug      = slugify(trim($_POST['slug'] ?? '') ?: $title);
    $client    = trim($_POST['client_name'] ?? '');
    $location  = trim($_POST['location'] ?? '');
    $compDate  = trim($_POST['completion_date'] ?? '');
    $shortDesc = trim($_POST['short_description'] ?? '');
    $rawDesc   = $_POST['description'] ?? '';
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDesc  = trim($_POST['meta_description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'projects', $editRow['image'] ?? null, $editRow === null);

    if ($title === '' || $shortDesc === '') {
        $error = 'Project Title and Short Description are required.';
    } elseif (!ckeImagesHaveAlt($rawDesc)) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanDesc = sanitizeHtml($rawDesc);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE projects SET title=:t, slug=:s, client_name=:cn, location=:loc, completion_date=:cd, short_description=:sd, description=:d, image=:img, image_alt=:alt, meta_title=:mt, meta_description=:md, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':t' => $title, ':s' => $slug, ':cn' => $client, ':loc' => $location, ':cd' => $compDate, ':sd' => $shortDesc, ':d' => $cleanDesc, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Project updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO projects (title, slug, client_name, location, completion_date, short_description, description, image, image_alt, meta_title, meta_description, sort_order, is_active) VALUES (:t, :s, :cn, :loc, :cd, :sd, :d, :img, :alt, :mt, :md, :so, :act)');
            $stmt->execute([':t' => $title, ':s' => $slug, ':cn' => $client, ':loc' => $location, ':cd' => $compDate, ':sd' => $shortDesc, ':d' => $cleanDesc, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Project added.');
        }
        redirect(ADMIN_URL . '/projects.php');
    }
}

$rows = $pdo->query('SELECT * FROM projects ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Project' : 'Add Project' ?></h6>
      <a href="<?= ADMIN_URL ?>/projects.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_project" value="1">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold">Project Title *</label>
            <input type="text" name="title" class="form-control" data-slug-source value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Slug *</label>
            <input type="text" name="slug" class="form-control" data-slug-target value="<?= e($_POST['slug'] ?? $editRow['slug'] ?? '') ?>" required>
          </div>
          <div class="col-md-1">
            <label class="form-label fw-semibold">Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_project']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Client Name</label>
            <input type="text" name="client_name" class="form-control" value="<?= e($_POST['client_name'] ?? $editRow['client_name'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Location</label>
            <input type="text" name="location" class="form-control" value="<?= e($_POST['location'] ?? $editRow['location'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Completion Year/Date</label>
            <input type="text" name="completion_date" class="form-control" value="<?= e($_POST['completion_date'] ?? $editRow['completion_date'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Short Description *</label>
            <input type="text" name="short_description" class="form-control" value="<?= e($_POST['short_description'] ?? $editRow['short_description'] ?? '') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Project Image <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['image'])): ?>
              <img src="<?= e(mediaUrl($editRow['image'])) ?>" alt="<?= imgAlt($editRow['image_alt'], $editRow['title']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Image Alt Text *</label>
            <input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Project Details (CKEditor 5)</label>
            <textarea name="description" class="form-control ckeditor" rows="8"><?= e($_POST['description'] ?? $editRow['description'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Title (SEO)</label>
            <input type="text" name="meta_title" class="form-control" value="<?= e($_POST['meta_title'] ?? $editRow['meta_title'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Description (SEO)</label>
            <input type="text" name="meta_description" class="form-control" value="<?= e($_POST['meta_description'] ?? $editRow['meta_description'] ?? '') ?>">
          </div>
          <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Project</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Our Projects</h6>
      <a href="<?= ADMIN_URL ?>/projects.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Project</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Image</th><th>Title</th><th>Location</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['title']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['title']) ?></td>
              <td class="small text-muted"><?= e($r['location']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/projects.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
