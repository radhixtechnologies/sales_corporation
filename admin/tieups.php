<?php
$pageTitle = 'Company Tie-Ups';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('company_tieups', 'tieups.php', ['logo']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM company_tieups WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_tieup'])) {
    requireCsrf();
    $name      = trim($_POST['name'] ?? '');
    $desc      = trim($_POST['description'] ?? '');
    $url       = trim($_POST['website_url'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('logo', 'logo_alt', 'tieups', $editRow['logo'] ?? null, $editRow === null);

    if ($name === '') {
        $error = 'Company Name is required.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE company_tieups SET name=:n, logo=:l, logo_alt=:la, description=:d, website_url=:u, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':n' => $name, ':l' => $imgRes['path'], ':la' => $imgRes['alt'], ':d' => $desc, ':u' => $url, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Company Tie-Up updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO company_tieups (name, logo, logo_alt, description, website_url, sort_order, is_active) VALUES (:n, :l, :la, :d, :u, :so, :act)');
            $stmt->execute([':n' => $name, ':l' => $imgRes['path'], ':la' => $imgRes['alt'], ':d' => $desc, ':u' => $url, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Company Tie-Up added.');
        }
        redirect(ADMIN_URL . '/tieups.php');
    }
}

$rows = $pdo->query('SELECT * FROM company_tieups ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Company Tie-Up' : 'Add Company Tie-Up' ?></h6>
      <a href="<?= ADMIN_URL ?>/tieups.php" class="btn btn-sm btn-outline-secondary">Back to List</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_tieup" value="1">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold">Company Name *</label>
            <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? $editRow['name'] ?? '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Website URL</label>
            <input type="url" name="website_url" class="form-control" value="<?= e($_POST['website_url'] ?? $editRow['website_url'] ?? '') ?>">
          </div>
          <div class="col-md-1">
            <label class="form-label fw-semibold">Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_tieup']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>>
              <label class="form-check-label" for="isActive">Active</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Short Description</label>
            <input type="text" name="description" class="form-control" value="<?= e($_POST['description'] ?? $editRow['description'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Partner Logo <?= $editRow ? '' : '*' ?></label>
            <input type="file" name="logo" class="form-control" accept="image/*" <?= $editRow ? '' : 'required' ?>>
            <?php if (!empty($editRow['logo'])): ?>
              <img src="<?= e(mediaUrl($editRow['logo'])) ?>" alt="<?= imgAlt($editRow['logo_alt'], $editRow['name']) ?>" class="table-thumb mt-2">
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Logo Alt Text *</label>
            <input type="text" name="logo_alt" class="form-control" value="<?= e($_POST['logo_alt'] ?? $editRow['logo_alt'] ?? '') ?>" required>
          </div>
          <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Tie-Up</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Company Tie-Ups</h6>
      <a href="<?= ADMIN_URL ?>/tieups.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Tie-Up</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Logo</th><th>Name</th><th>Description</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td><img src="<?= e(mediaUrl($r['logo'])) ?>" alt="<?= imgAlt($r['logo_alt'], $r['name']) ?>" class="table-thumb"></td>
              <td class="fw-semibold"><?= e($r['name']) ?></td>
              <td class="small text-muted"><?= e($r['description']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/tieups.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
