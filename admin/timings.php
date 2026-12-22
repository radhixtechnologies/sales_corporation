<?php
$pageTitle = 'Business Timing';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('timings', 'timings.php');

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM timings WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_timing'])) {
    requireCsrf();
    $dayLabel  = trim($_POST['day_label'] ?? '');
    $openTime  = trim($_POST['open_time'] ?? '');
    $closeTime = trim($_POST['close_time'] ?? '');
    $isClosed  = isset($_POST['is_closed']) ? 1 : 0;
    $note      = trim($_POST['note'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    if ($dayLabel === '') {
        $error = 'Day Label is required.';
    } else {
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE timings SET day_label=:dl, open_time=:ot, close_time=:ct, is_closed=:ic, note=:nt, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':dl' => $dayLabel, ':ot' => $openTime ?: null, ':ct' => $closeTime ?: null, ':ic' => $isClosed, ':nt' => $note, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Timing updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO timings (day_label, open_time, close_time, is_closed, note, sort_order, is_active) VALUES (:dl, :ot, :ct, :ic, :nt, :so, :act)');
            $stmt->execute([':dl' => $dayLabel, ':ot' => $openTime ?: null, ':ct' => $closeTime ?: null, ':ic' => $isClosed, ':nt' => $note, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Timing added.');
        }
        redirect(ADMIN_URL . '/timings.php');
    }
}

$rows = $pdo->query('SELECT * FROM timings ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Timing' : 'Add Timing' ?></h6>
      <a href="<?= ADMIN_URL ?>/timings.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="save_timing" value="1">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label fw-semibold">Day(s) *</label><input type="text" name="day_label" class="form-control" placeholder="e.g. Monday - Friday" value="<?= e($_POST['day_label'] ?? $editRow['day_label'] ?? '') ?>" required></div>
          <div class="col-md-2"><label class="form-label fw-semibold">Open Time</label><input type="text" name="open_time" class="form-control" placeholder="09:30 AM" value="<?= e($_POST['open_time'] ?? $editRow['open_time'] ?? '') ?>"></div>
          <div class="col-md-2"><label class="form-label fw-semibold">Close Time</label><input type="text" name="close_time" class="form-control" placeholder="06:30 PM" value="<?= e($_POST['close_time'] ?? $editRow['close_time'] ?? '') ?>"></div>
          <div class="col-md-2"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-2 d-flex align-items-end gap-3">
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_closed" id="isClosed" <?= (!isset($_POST['save_timing']) ? ($editRow['is_closed'] ?? 0) : isset($_POST['is_closed'])) ? 'checked' : '' ?>><label class="form-check-label small" for="isClosed">Closed</label></div>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_timing']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label small" for="isActive">Active</label></div>
          </div>
          <div class="col-12"><label class="form-label fw-semibold">Note</label><input type="text" name="note" class="form-control" value="<?= e($_POST['note'] ?? $editRow['note'] ?? '') ?>"></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Timing</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Business Timings</h6>
      <a href="<?= ADMIN_URL ?>/timings.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Timing</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Day(s)</th><th>Hours</th><th>Note</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td class="fw-semibold"><?= e($r['day_label']) ?></td>
              <td><?= $r['is_closed'] ? '<span class="badge bg-danger-subtle text-danger">Closed</span>' : e($r['open_time'] . ' - ' . $r['close_time']) ?></td>
              <td class="small text-muted"><?= e($r['note']) ?></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/timings.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
