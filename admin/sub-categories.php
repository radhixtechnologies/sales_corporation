<?php
$pageTitle = 'Sub Categories (Service Items)';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('sub_categories', 'sub-categories.php', ['image', 'pdf_datasheet']);

$pdo = getDB();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll();
$filterCat = (int) ($_GET['cat'] ?? 0);
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM sub_categories WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_subcat'])) {
    requireCsrf();
    $catId      = (int) ($_POST['category_id'] ?? 0);
    $name       = trim($_POST['name'] ?? '');
    $slug       = slugify(trim($_POST['slug'] ?? '') ?: $name);
    $desc       = trim($_POST['description'] ?? '');
    $rawContent = $_POST['content'] ?? '';
    $rawFeat    = $_POST['features'] ?? '';
    $rawUses    = $_POST['uses'] ?? '';
    $packaging  = trim($_POST['packaging'] ?? '');
    $colour     = trim($_POST['colour'] ?? '');
    $rawDetails = $_POST['product_details'] ?? '';
    $rawApp     = $_POST['application_info'] ?? '';
    $metaTitle  = trim($_POST['meta_title'] ?? '');
    $metaDesc   = trim($_POST['meta_description'] ?? '');
    $sortOrder  = (int) ($_POST['sort_order'] ?? 0);
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'products', $editRow['image'] ?? null, $editRow === null);
    $pdfPath = $editRow['pdf_datasheet'] ?? null;

    if (!empty($_POST['remove_pdf']) && $pdfPath) {
        deleteUploadedFile($pdfPath);
        $pdfPath = null;
    }

    if (!empty($_FILES['pdf_datasheet']['name']) && ($_FILES['pdf_datasheet']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $pup = handlePdfUpload($_FILES['pdf_datasheet']);
        if (!$pup['success']) {
            $error = $pup['error'];
        } else {
            if ($pdfPath) {
                deleteUploadedFile($pdfPath);
            }
            $pdfPath = $pup['path'];
        }
    }

    // Check slug uniqueness within the selected category
    if ($error === '' && $catId > 0) {
        $dupStmt = $pdo->prepare('SELECT id FROM sub_categories WHERE category_id = :cid AND slug = :s AND id != :id LIMIT 1');
        $dupStmt->execute([':cid' => $catId, ':s' => $slug, ':id' => (int) ($editRow['id'] ?? 0)]);
        if ($dupStmt->fetch()) {
            $error = 'This slug already exists in the selected category.';
        }
    }

    if ($error === '' && ($catId <= 0 || $name === '')) {
        $error = 'Parent Category and Sub Category Name are required.';
    } elseif ($error === '' && (!ckeImagesHaveAlt($rawContent) || !ckeImagesHaveAlt($rawFeat) || !ckeImagesHaveAlt($rawUses) || !ckeImagesHaveAlt($rawDetails) || !ckeImagesHaveAlt($rawApp))) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($error === '' && $imgRes['error']) {
        $error = $imgRes['error'];
    } elseif ($error === '') {
        $cleanContent = sanitizeHtml($rawContent);
        $cleanFeat    = sanitizeHtml($rawFeat);
        $cleanUses    = sanitizeHtml($rawUses);
        $cleanDetails = sanitizeHtml($rawDetails);
        $cleanApp     = sanitizeHtml($rawApp);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE sub_categories SET category_id=:cid, name=:n, slug=:s, description=:d, content=:cnt, features=:ft, uses=:us, packaging=:pkg, colour=:col, product_details=:pd, application_info=:app, pdf_datasheet=:pdf, image=:img, image_alt=:alt, meta_title=:mt, meta_description=:md, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':cid' => $catId, ':n' => $name, ':s' => $slug, ':d' => $desc, ':cnt' => $cleanContent, ':ft' => $cleanFeat, ':us' => $cleanUses, ':pkg' => $packaging, ':col' => $colour, ':pd' => $cleanDetails, ':app' => $cleanApp, ':pdf' => $pdfPath, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Sub Category updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO sub_categories (category_id, name, slug, description, content, features, uses, packaging, colour, product_details, application_info, pdf_datasheet, image, image_alt, meta_title, meta_description, sort_order, is_active) VALUES (:cid, :n, :s, :d, :cnt, :ft, :us, :pkg, :col, :pd, :app, :pdf, :img, :alt, :mt, :md, :so, :act)');
            $stmt->execute([':cid' => $catId, ':n' => $name, ':s' => $slug, ':d' => $desc, ':cnt' => $cleanContent, ':ft' => $cleanFeat, ':us' => $cleanUses, ':pkg' => $packaging, ':col' => $colour, ':pd' => $cleanDetails, ':app' => $cleanApp, ':pdf' => $pdfPath, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Sub Category added.');
        }
        redirect(ADMIN_URL . '/sub-categories.php' . ($catId ? '?cat=' . $catId : ''));
    }
}

$sql = 'SELECT s.*, c.name AS category_name, c.slug AS category_slug FROM sub_categories s LEFT JOIN categories c ON c.id = s.category_id';
$params = [];
if ($filterCat > 0) {
    $sql .= ' WHERE s.category_id = :fc';
    $params[':fc'] = $filterCat;
}
$sql .= ' ORDER BY c.sort_order ASC, s.sort_order ASC, s.id ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Sub Category: ' . e($editRow['name']) : 'Add Sub Category' ?></h6>
      <a href="<?= ADMIN_URL ?>/sub-categories.php<?= $filterCat ? '?cat=' . $filterCat : '' ?>" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_subcat" value="1">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Parent Category *</label>
            <select name="category_id" class="form-select" required>
              <option value="">-- Select Category --</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($_POST['category_id'] ?? $editRow['category_id'] ?? $filterCat) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Sub Category Name *</label>
            <input type="text" name="name" class="form-control" data-slug-source value="<?= e($_POST['name'] ?? $editRow['name'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Slug * <small class="text-muted">(Unique within category)</small></label>
            <input type="text" name="slug" class="form-control" data-slug-target value="<?= e($_POST['slug'] ?? $editRow['slug'] ?? '') ?>" required>
          </div>
          <div class="col-md-9">
            <label class="form-label fw-semibold">Short Description</label>
            <input type="text" name="description" class="form-control" value="<?= e($_POST['description'] ?? $editRow['description'] ?? '') ?>">
          </div>
          <div class="col-md-1">
            <label class="form-label fw-semibold">Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_subcat']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Image <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['image'])): ?>
              <img src="<?= e(mediaUrl($editRow['image'])) ?>" alt="<?= imgAlt($editRow['image_alt'], $editRow['name']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Image Alt Text *</label>
            <input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">PDF Datasheet <small class="text-muted">(max 10MB)</small></label>
            <input type="file" name="pdf_datasheet" class="form-control" accept="application/pdf">
            <?php if (!empty($editRow['pdf_datasheet'])): ?>
              <div class="mt-2 d-flex align-items-center gap-2 small">
                <a href="<?= e(mediaUrl($editRow['pdf_datasheet'])) ?>" target="_blank" class="text-primary"><i class="bi bi-file-pdf"></i> Current PDF</a>
                <label class="form-check-label text-danger"><input type="checkbox" name="remove_pdf" value="1"> Remove</label>
              </div>
            <?php endif; ?>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Description / Content (CKEditor 5)</label>
            <textarea name="content" class="form-control ckeditor" rows="6"><?= e($_POST['content'] ?? $editRow['content'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Advantages / Features (CKEditor 5)</label>
            <textarea name="features" class="form-control ckeditor" rows="5"><?= e($_POST['features'] ?? $editRow['features'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Usage / Applications (CKEditor 5)</label>
            <textarea name="uses" class="form-control ckeditor" rows="5"><?= e($_POST['uses'] ?? $editRow['uses'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Packaging</label>
            <input type="text" name="packaging" class="form-control" placeholder="e.g. 200g, 1kg, 5kg, 10kg, 20kg, 230kg" value="<?= e($_POST['packaging'] ?? $editRow['packaging'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Colour / Appearance</label>
            <input type="text" name="colour" class="form-control" placeholder="e.g. Brown Liquid / Grey Powder" value="<?= e($_POST['colour'] ?? $editRow['colour'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Product Details / Standards (CKEditor 5)</label>
            <textarea name="product_details" class="form-control ckeditor" rows="5"><?= e($_POST['product_details'] ?? $editRow['product_details'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Application Steps &amp; Consumption (CKEditor 5)</label>
            <textarea name="application_info" class="form-control ckeditor" rows="5"><?= e($_POST['application_info'] ?? $editRow['application_info'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Title (SEO)</label>
            <input type="text" name="meta_title" class="form-control" value="<?= e($_POST['meta_title'] ?? $editRow['meta_title'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meta Description (SEO)</label>
            <input type="text" name="meta_description" class="form-control" value="<?= e($_POST['meta_description'] ?? $editRow['meta_description'] ?? '') ?>">
          </div>
          <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Sub Category</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
      <h6 class="mb-0 fw-bold">Sub Categories (<?= count($rows) ?>)</h6>
      <div class="d-flex gap-2 align-items-center">
        <form method="get" class="d-flex gap-2">
          <select name="cat" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $filterCat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <a href="<?= ADMIN_URL ?>/sub-categories.php?action=add<?= $filterCat ? '&cat=' . $filterCat : '' ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Sub Category</a>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Image</th><th>Category</th><th>Sub Category</th><th>URL</th><th>PDF</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['name']) ?>" class="table-thumb"></td>
              <td><span class="badge bg-light text-dark border"><?= e($r['category_name'] ?? '-') ?></span></td>
              <td class="fw-semibold"><?= e($r['name']) ?></td>
              <td class="small"><code>/services/<?= e($r['category_slug']) ?>/<?= e($r['slug']) ?></code></td>
              <td><?= !empty($r['pdf_datasheet']) ? '<i class="bi bi-file-pdf text-danger"></i>' : '-' ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/sub-categories.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
