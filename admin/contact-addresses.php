<?php
$pageTitle = 'Contact Addresses';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('contact_addresses', 'contact-addresses.php');

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM contact_addresses WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_addr'])) {
    requireCsrf();
    $branch   = trim($_POST['branch_name'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $mapUrl   = trim($_POST['map_embed_url'] ?? '');
    $inFooter = isset($_POST['show_in_footer']) ? 1 : 0;
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    if ($branch === '' || $address === '') {
        $error = 'Branch Name and Address are required.';
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE contact_addresses SET branch_name=:b, address=:ad, phone=:ph, email=:em, map_embed_url=:mp, show_in_footer=:sf, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':b' => $branch, ':ad' => $address, ':ph' => $phone, ':em' => $email, ':mp' => $mapUrl, ':sf' => $inFooter, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Address updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO contact_addresses (branch_name, address, phone, email, map_embed_url, show_in_footer, sort_order, is_active) VALUES (:b, :ad, :ph, :em, :mp, :sf, :so, :act)');
            $stmt->execute([':b' => $branch, ':ad' => $address, ':ph' => $phone, ':em' => $email, ':mp' => $mapUrl, ':sf' => $inFooter, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Address added.');
        }
        redirect(ADMIN_URL . '/contact-addresses.php');
    }
}

$rows = $pdo->query('SELECT * FROM contact_addresses ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Contact Address' : 'Add Contact Address' ?></h6>
      <a href="<?= ADMIN_URL ?>/contact-addresses.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="save_addr" value="1">
        <div class="row g-3">
          <div class="col-md-5"><label class="form-label fw-semibold">Branch Name *</label><input type="text" name="branch_name" class="form-control" value="<?= e($_POST['branch_name'] ?? $editRow['branch_name'] ?? '') ?>" required></div>
          <div class="col-md-3"><label class="form-label fw-semibold">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? $editRow['phone'] ?? '') ?>"></div>
          <div class="col-md-2"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-2 d-flex align-items-end gap-2">
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_addr']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div>
          </div>
          <div class="col-12"><label class="form-label fw-semibold">Address *</label><textarea name="address" class="form-control" rows="2" required><?= e($_POST['address'] ?? $editRow['address'] ?? '') ?></textarea></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? $editRow['email'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Google Map Embed URL</label><input type="url" name="map_embed_url" class="form-control" value="<?= e($_POST['map_embed_url'] ?? $editRow['map_embed_url'] ?? '') ?>"></div>
          <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="show_in_footer" id="showFooter" <?= (!isset($_POST['save_addr']) ? ($editRow['show_in_footer'] ?? 1) : isset($_POST['show_in_footer'])) ? 'checked' : '' ?>><label class="form-check-label small" for="showFooter">Show in Footer</label></div></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Address</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Contact Addresses</h6>
      <a href="<?= ADMIN_URL ?>/contact-addresses.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Address</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Branch</th><th>Address</th><th>Footer</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td class="fw-semibold"><?= e($r['branch_name']) ?></td>
              <td class="small"><?= e($r['address']) ?></td>
              <td><?= $r['show_in_footer'] ? '<span class="badge bg-info-subtle text-info">Yes</span>' : 'No' ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/contact-addresses.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
