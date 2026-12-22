<?php
$pageTitle = 'Products & Services';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('products', 'products.php', ['image']);

$pdo = getDB();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll();
$subCategories = $pdo->query('SELECT id, category_id, name FROM sub_categories ORDER BY sort_order ASC, name ASC')->fetchAll();

$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    requireCsrf();
    $catId     = (int) ($_POST['category_id'] ?? 0);
    $subCatId  = !empty($_POST['sub_category_id']) ? (int) $_POST['sub_category_id'] : null;
    $name      = trim($_POST['name'] ?? '');
    $slug      = slugify(trim($_POST['slug'] ?? '') ?: $name);
    $shortDesc = trim($_POST['short_description'] ?? '');
    $rawDesc   = $_POST['description'] ?? '';
    $rawSpec   = $_POST['specifications'] ?? '';
    $featured  = isset($_POST['is_featured_service']) ? 1 : 0;
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDesc  = trim($_POST['meta_description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'products', $editRow['image'] ?? null, $editRow === null);

    if ($catId <= 0 || $name === '' || $shortDesc === '') {
        $error = 'Category, Product Name, and Short Description are required.';
    } elseif (!ckeImagesHaveAlt($rawDesc) || !ckeImagesHaveAlt($rawSpec)) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanDesc = sanitizeHtml($rawDesc);
        $cleanSpec = sanitizeHtml($rawSpec);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE products SET category_id=:cid, sub_category_id=:scid, name=:n, slug=:s, short_description=:sd, description=:d, specifications=:sp, image=:img, image_alt=:alt, is_featured_service=:feat, meta_title=:mt, meta_description=:md, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':cid' => $catId, ':scid' => $subCatId, ':n' => $name, ':s' => $slug, ':sd' => $shortDesc, ':d' => $cleanDesc, ':sp' => $cleanSpec, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':feat' => $featured, ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Product updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (category_id, sub_category_id, name, slug, short_description, description, specifications, image, image_alt, is_featured_service, meta_title, meta_description, sort_order, is_active) VALUES (:cid, :scid, :n, :s, :sd, :d, :sp, :img, :alt, :feat, :mt, :md, :so, :act)');
            $stmt->execute([':cid' => $catId, ':scid' => $subCatId, ':n' => $name, ':s' => $slug, ':sd' => $shortDesc, ':d' => $cleanDesc, ':sp' => $cleanSpec, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':feat' => $featured, ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Product added.');
        }
        redirect(ADMIN_URL . '/products.php');
    }
}

$rows = $pdo->query('SELECT p.*, c.name AS cat_name, sc.name AS subcat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id ORDER BY p.sort_order ASC, p.id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Product / Service' : 'Add Product / Service' ?></h6>
      <a href="<?= ADMIN_URL ?>/products.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_product" value="1">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Category *</label>
            <select name="category_id" class="form-select" required>
              <option value="">-- Select Category --</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($_POST['category_id'] ?? $editRow['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Sub Category</label>
            <select name="sub_category_id" class="form-select">
              <option value="">-- Optional Sub Category --</option>
              <?php foreach ($subCategories as $sc): ?>
                <option value="<?= (int) $sc['id'] ?>" <?= ((int) ($_POST['sub_category_id'] ?? $editRow['sub_category_id'] ?? 0) === (int) $sc['id']) ? 'selected' : '' ?>><?= e($sc['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end gap-3">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_product']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Product / Service Name *</label>
            <input type="text" name="name" class="form-control" data-slug-source value="<?= e($_POST['name'] ?? $editRow['name'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Slug *</label>
            <input type="text" name="slug" class="form-control" data-slug-target value="<?= e($_POST['slug'] ?? $editRow['slug'] ?? '') ?>" required>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_featured_service" id="isFeat" <?= (!isset($_POST['save_product']) ? ($editRow['is_featured_service'] ?? 1) : isset($_POST['is_featured_service'])) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="isFeat">Show on Home</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Short Description *</label>
            <input type="text" name="short_description" class="form-control" value="<?= e($_POST['short_description'] ?? $editRow['short_description'] ?? '') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Product Image <?= $editRow ? '' : '*' ?></label>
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
            <label class="form-label fw-semibold">Full Description (CKEditor 5)</label>
            <textarea name="description" class="form-control ckeditor" rows="8"><?= e($_POST['description'] ?? $editRow['description'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Technical Specifications (CKEditor 5)</label>
            <textarea name="specifications" class="form-control ckeditor" rows="5"><?= e($_POST['specifications'] ?? $editRow['specifications'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Title (SEO)</label>
            <input type="text" name="meta_title" class="form-control" value="<?= e($_POST['meta_title'] ?? $editRow['meta_title'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Description (SEO)</label>
            <input type="text" name="meta_description" class="form-control" value="<?= e($_POST['meta_description'] ?? $editRow['meta_description'] ?? '') ?>">
          </div>
          <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Product</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Products &amp; Services</h6>
      <a href="<?= ADMIN_URL ?>/products.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Image</th><th>Name</th><th>Category</th><th>Home</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['name']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['name']) ?></td>
              <td class="small"><?= e($r['cat_name']) ?><?= $r['subcat_name'] ? ' &rsaquo; ' . e($r['subcat_name']) : '' ?></td>
              <td><?= $r['is_featured_service'] ? '<span class="badge bg-info-subtle text-info">Featured</span>' : '-' ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/products.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
