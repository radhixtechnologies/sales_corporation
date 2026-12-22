<?php
$pageTitle = 'Locations';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('locations', 'locations.php', ['image']);

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM locations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_loc'])) {
    requireCsrf();
    $name      = trim($_POST['name'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $city      = trim($_POST['city'] ?? '');
    $state     = trim($_POST['state'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $mapUrl    = trim($_POST['map_embed_url'] ?? '');
    $desc      = trim($_POST['description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    $imgRes = processImageField('image', 'image_alt', 'pages', $editRow['image'] ?? null, false);

    if ($name === '' || $address === '' || $city === '') {
        $error = 'Location Name, Address, and City are required.';
    } elseif ($imgRes['error']) {
        $error = $imgRes['error'];
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE locations SET name=:n, address=:ad, city=:c, state=:st, phone=:ph, email=:em, map_embed_url=:mp, description=:d, image=:img, image_alt=:alt, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':n' => $name, ':ad' => $address, ':c' => $city, ':st' => $state, ':ph' => $phone, ':em' => $email, ':mp' => $mapUrl, ':d' => $desc, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'] ?: $name, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Location updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO locations (name, address, city, state, phone, email, map_embed_url, description, image, image_alt, sort_order, is_active) VALUES (:n, :ad, :c, :st, :ph, :em, :mp, :d, :img, :alt, :so, :act)');
            $stmt->execute([':n' => $name, ':ad' => $address, ':c' => $city, ':st' => $state, ':ph' => $phone, ':em' => $email, ':mp' => $mapUrl, ':d' => $desc, ':img' => $imgRes['path'], ':alt' => $imgRes['alt'] ?: $name, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Location added.');
        }
        redirect(ADMIN_URL . '/locations.php');
    }
}

$rows = $pdo->query('SELECT * FROM locations ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Location' : 'Add Location' ?></h6>
      <a href="<?= ADMIN_URL ?>/locations.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="save_loc" value="1">
        <div class="row g-3">
          <div class="col-md-5"><label class="form-label fw-semibold">Location / Branch Name *</label><input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? $editRow['name'] ?? '') ?>" required></div>
          <div class="col-md-2"><label class="form-label fw-semibold">City *</label><input type="text" name="city" class="form-control" value="<?= e($_POST['city'] ?? $editRow['city'] ?? '') ?>" required></div>
          <div class="col-md-2"><label class="form-label fw-semibold">State *</label><input type="text" name="state" class="form-control" value="<?= e($_POST['state'] ?? $editRow['state'] ?? '') ?>" required></div>
          <div class="col-md-1"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_loc']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
          <div class="col-12"><label class="form-label fw-semibold">Full Address *</label><textarea name="address" class="form-control" rows="2" required><?= e($_POST['address'] ?? $editRow['address'] ?? '') ?></textarea></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? $editRow['phone'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? $editRow['email'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Google Map Embed URL</label><input type="url" name="map_embed_url" class="form-control" placeholder="https://www.google.com/maps?q=...&output=embed" value="<?= e($_POST['map_embed_url'] ?? $editRow['map_embed_url'] ?? '') ?>"></div>
          <div class="col-12"><label class="form-label fw-semibold">Description</label><input type="text" name="description" class="form-control" value="<?= e($_POST['description'] ?? $editRow['description'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Location Image</label><input type="file" name="image" class="form-control" accept="image/*"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Image Alt Text</label><input type="text" name="image_alt" class="form-control" value="<?= e($_POST['image_alt'] ?? $editRow['image_alt'] ?? '') ?>"></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Location</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Our Locations</h6>
      <a href="<?= ADMIN_URL ?>/locations.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Location</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Name</th><th>City</th><th>Phone</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td class="fw-semibold"><?= e($r['name']) ?></td>
              <td><?= e($r['city']) ?>, <?= e($r['state']) ?></td>
              <td class="small"><?= e($r['phone']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/locations.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
