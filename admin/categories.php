<?php
$pageTitle = 'Categories (Services)';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('categories', 'categories.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_cat'])) {
    requireCsrf();
    $name       = trim($_POST['name'] ?? '');
    $slug       = slugify(trim($_POST['slug'] ?? '') ?: $name);
    $desc       = trim($_POST['description'] ?? '');
    $rawContent = $_POST['content'] ?? '';
    $metaTitle  = trim($_POST['meta_title'] ?? '');
    $metaDesc   = trim($_POST['meta_description'] ?? '');
    $sortOrder  = (int) ($_POST['sort_order'] ?? 0);
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'products', $editRow['image'] ?? null, $editRow === null);

    if ($name === '') {
        $error = 'Category Name is required.';
    } elseif (!ckeImagesHaveAlt($rawContent)) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanContent = sanitizeHtml($rawContent);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE categories SET name=:n, slug=:s, description=:d, content=:cnt, image=:img, image_alt=:alt, meta_title=:mt, meta_description=:md, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':n' => $name, ':s' => $slug, ':d' => $desc, ':cnt' => $cleanContent, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Category updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description, content, image, image_alt, meta_title, meta_description, sort_order, is_active) VALUES (:n, :s, :d, :cnt, :img, :alt, :mt, :md, :so, :act)');
            $stmt->execute([':n' => $name, ':s' => $slug, ':d' => $desc, ':cnt' => $cleanContent, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Category added.');
        }
        redirect(ADMIN_URL . '/categories.php');
    }
}

$rows = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM sub_categories sc WHERE sc.category_id = c.id) AS sub_count FROM categories c ORDER BY c.sort_order ASC, c.id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Category' : 'Add Category' ?></h6>
      <a href="<?= ADMIN_URL ?>/categories.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_cat" value="1">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold">Category Name *</label>
            <input type="text" name="name" class="form-control" data-slug-source value="<?= e($_POST['name'] ?? $editRow['name'] ?? '') ?>" required>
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
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_cat']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Short Description</label>
            <textarea name="description" class="form-control" rows="2"><?= e($_POST['description'] ?? $editRow['description'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Category Image <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['image'])): ?>
              <img src="<?= e(mediaUrl($editRow['image'])) ?>" alt="<?= imgAlt($editRow['image_alt'], $editRow['name']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Image Alt Text *</label>
            <input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Category Page Content (CKEditor 5)</label>
            <textarea name="content" class="form-control ckeditor" rows="7"><?= e($_POST['content'] ?? $editRow['content'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Title (SEO)</label>
            <input type="text" name="meta_title" class="form-control" value="<?= e($_POST['meta_title'] ?? $editRow['meta_title'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Description (SEO)</label>
            <input type="text" name="meta_description" class="form-control" value="<?= e($_POST['meta_description'] ?? $editRow['meta_description'] ?? '') ?>">
          </div>
          <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Category</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Service Categories (<?= count($rows) ?>)</h6>
      <a href="<?= ADMIN_URL ?>/categories.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Category</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Image</th><th>Name</th><th>URL</th><th>Items</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['name']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['name']) ?></td>
              <td><code>/services/<?= e($r['slug']) ?></code></td>
              <td><a href="<?= ADMIN_URL ?>/sub-categories.php?cat=<?= (int) $r['id'] ?>" class="badge bg-info-subtle text-info text-decoration-none"><?= (int) $r['sub_count'] ?> items</a></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/categories.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
