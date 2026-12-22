<?php
$pageTitle = 'Blogs';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('blogs', 'blogs.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM blogs WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_blog'])) {
    requireCsrf();
    $title     = trim($_POST['title'] ?? '');
    $slug      = slugify(trim($_POST['slug'] ?? '') ?: $title);
    $author    = trim($_POST['author'] ?? 'Technical Desk');
    $pubDate   = trim($_POST['published_date'] ?? date('Y-m-d'));
    $excerpt   = trim($_POST['short_excerpt'] ?? '');
    $rawHtml   = $_POST['content'] ?? '';
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDesc  = trim($_POST['meta_description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'blogs', $editRow['image'] ?? null, $editRow === null);

    if ($title === '' || $excerpt === '') {
        $error = 'Blog Title and Short Excerpt are required.';
    } elseif (!ckeImagesHaveAlt($rawHtml)) {
        $error = 'Every image inside CKEditor content must have Alt Text before saving.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        $cleanHtml = sanitizeHtml($rawHtml);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE blogs SET title=:t, slug=:s, author=:au, published_date=:pd, short_excerpt=:ex, content=:c, image=:img, image_alt=:alt, meta_title=:mt, meta_description=:md, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':t' => $title, ':s' => $slug, ':au' => $author, ':pd' => $pubDate, ':ex' => $excerpt, ':c' => $cleanHtml, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Blog updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO blogs (title, slug, author, published_date, short_excerpt, content, image, image_alt, meta_title, meta_description, sort_order, is_active) VALUES (:t, :s, :au, :pd, :ex, :c, :img, :alt, :mt, :md, :so, :act)');
            $stmt->execute([':t' => $title, ':s' => $slug, ':au' => $author, ':pd' => $pubDate, ':ex' => $excerpt, ':c' => $cleanHtml, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'], ':mt' => $metaTitle, ':md' => $metaDesc, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Blog published.');
        }
        redirect(ADMIN_URL . '/blogs.php');
    }
}

$rows = $pdo->query('SELECT * FROM blogs ORDER BY published_date DESC, sort_order ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Blog Post' : 'Add Blog Post' ?></h6>
      <a href="<?= ADMIN_URL ?>/blogs.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_blog" value="1">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Title *</label><input type="text" name="title" class="form-control" data-slug-source value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Slug *</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($_POST['slug'] ?? $editRow['slug'] ?? '') ?>" required></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Author</label><input type="text" name="author" class="form-control" value="<?= e($_POST['author'] ?? $editRow['author'] ?? 'Technical Desk') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Published Date</label><input type="date" name="published_date" class="form-control" value="<?= e($_POST['published_date'] ?? $editRow['published_date'] ?? date('Y-m-d')) ?>"></div>
          <div class="col-md-2"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_blog']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
          <div class="col-12"><label class="form-label fw-semibold">Short Excerpt *</label><input type="text" name="short_excerpt" class="form-control" value="<?= e($_POST['short_excerpt'] ?? $editRow['short_excerpt'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Featured Image <?= $editRow ? '' : '*' ?></label><input type="file" name="image" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Image Alt Text *</label><input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>" required></div>
          <div class="col-12"><label class="form-label fw-semibold">Content (CKEditor 5) *</label><textarea name="content" class="form-control ckeditor" rows="10"><?= e($_POST['content'] ?? $editRow['content'] ?? '') ?></textarea></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Meta Title (SEO)</label><input type="text" name="meta_title" class="form-control" value="<?= e($_POST['meta_title'] ?? $editRow['meta_title'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Meta Description (SEO)</label><input type="text" name="meta_description" class="form-control" value="<?= e($_POST['meta_description'] ?? $editRow['meta_description'] ?? '') ?>"></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Blog Post</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Blog Posts</h6>
      <a href="<?= ADMIN_URL ?>/blogs.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Blog</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Image</th><th>Title</th><th>Date</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><img src="<?= e(mediaUrl($r['image'])) ?>" alt="<?= imgAlt($r['image_alt'], $r['title']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['title']) ?></td>
              <td class="small text-muted"><?= e(formatDate($r['published_date'])) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/blogs.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
