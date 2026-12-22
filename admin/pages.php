<?php
$pageTitle = 'Pages (CKEditor)';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('pages', 'pages.php', ['featured_image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM pages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
    if (!$editRow) {
        setFlash('danger', 'Page not found.');
        redirect(ADMIN_URL . '/pages.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
    requireCsrf();
    $title     = trim($_POST['title'] ?? '');
    $slug      = slugify(trim($_POST['slug'] ?? '') ?: $title);
    $subtitle  = trim($_POST['subtitle'] ?? '');
    $rawHtml   = $_POST['content'] ?? '';
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDesc  = trim($_POST['meta_description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $hasNewImg = !empty($_FILES['featured_image']['name']);
    $imgRes = ['error' => null, 'path' => $editRow['featured_image'] ?? null, 'alt' => trim($_POST['image_alt'] ?? '')];
    if ($hasNewImg || !empty($editRow['featured_image'])) {
        $imgRes = processImageField('featured_image', 'image_alt', 'pages', $editRow['featured_image'] ?? null, false);
    }

    if ($title === '') {
        $error = 'Page title is required.';
    } elseif (!ckeImagesHaveAlt($rawHtml)) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanHtml = sanitizeHtml($rawHtml);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE pages SET slug=:sl, title=:t, subtitle=:st, content=:c, featured_image=:img, image_alt=:alt, meta_title=:mt, meta_description=:md, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([
                ':sl' => $slug, ':t' => $title, ':st' => $subtitle, ':c' => $cleanHtml,
                ':img' => $imgRes['path'], ':alt' => $imgRes['alt'],
                ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']
            ]);
            setFlash('success', 'Page updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO pages (slug, title, subtitle, content, featured_image, image_alt, meta_title, meta_description, sort_order, is_active) VALUES (:sl, :t, :st, :c, :img, :alt, :mt, :md, :so, :act)');
            $stmt->execute([
                ':sl' => $slug, ':t' => $title, ':st' => $subtitle, ':c' => $cleanHtml,
                ':img' => $imgRes['path'], ':alt' => $imgRes['alt'],
                ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive
            ]);
            setFlash('success', 'Page created.');
        }
        redirect(ADMIN_URL . '/pages.php');
    }
}

$rows = $pdo->query('SELECT * FROM pages ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Page: ' . e($editRow['title']) : 'Add New Page' ?></h6>
      <a href="<?= ADMIN_URL ?>/pages.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_page" value="1">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold">Page Title *</label>
            <input type="text" name="title" class="form-control" data-slug-source value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">URL Slug *</label>
            <input type="text" name="slug" class="form-control" data-slug-target value="<?= e($_POST['slug'] ?? $editRow['slug'] ?? '') ?>" required>
          </div>
          <div class="col-md-1">
            <label class="form-label fw-semibold">Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_page']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Subtitle</label>
            <input type="text" name="subtitle" class="form-control" value="<?= e($_POST['subtitle'] ?? $editRow['subtitle'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Featured Image</label>
            <input type="file" name="featured_image" class="form-control" accept="image/*">
            <?php if (!empty($editRow['featured_image'])): ?>
              <img src="<?= e(mediaUrl($editRow['featured_image'])) ?>" alt="<?= imgAlt($editRow['image_alt'], $editRow['title']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Image Alt Text <small class="text-muted">(Required if image set)</small></label>
            <input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Page Content (CKEditor 5) *</label>
            <textarea name="content" class="form-control ckeditor" rows="10"><?= e($_POST['content'] ?? $editRow['content'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Title (SEO)</label>
            <input type="text" name="meta_title" class="form-control" value="<?= e($_POST['meta_title'] ?? $editRow['meta_title'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Description (SEO)</label>
            <input type="text" name="meta_description" class="form-control" value="<?= e($_POST['meta_description'] ?? $editRow['meta_description'] ?? '') ?>">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Page</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">CMS Pages</h6>
      <a href="<?= ADMIN_URL ?>/pages.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Page</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr><th>Order</th><th>Title</th><th>Slug</th><th>Status</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td class="fw-semibold"><?= e($r['title']) ?></td>
              <td><code><?= e($r['slug']) ?></code></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/pages.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
