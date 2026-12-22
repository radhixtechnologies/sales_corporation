<?php
require_once __DIR__ . '/includes/auth.php';
requireAdminLogin();
$pdo = getDB();

// Export CSV before any HTML output
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="enquiries_' . date('Y-m-d_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Source', 'Name', 'Phone', 'Email', 'Customer Type', 'Product', 'Subject', 'Requirement', 'Status', 'Created At']);
    $stmt = $pdo->query('SELECT id, enquiry_source, name, phone, email, customer_type, product_name, subject, requirement, status, created_at FROM enquiries ORDER BY created_at DESC');
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    requireCsrf();
    $id = (int) $_POST['enquiry_id'];
    $status = in_array($_POST['status'] ?? '', ['new', 'read', 'replied'], true) ? $_POST['status'] : 'read';
    $stmt = $pdo->prepare('UPDATE enquiries SET status = :s WHERE id = :id');
    $stmt->execute([':s' => $status, ':id' => $id]);
    setFlash('success', 'Enquiry status updated.');
    redirect(ADMIN_URL . '/enquiries.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    requireCsrf();
    $stmt = $pdo->prepare('DELETE FROM enquiries WHERE id = :id');
    $stmt->execute([':id' => (int) $_POST['delete_id']]);
    setFlash('success', 'Enquiry deleted.');
    redirect(ADMIN_URL . '/enquiries.php');
}

$pageTitle = 'Enquiries';
require_once __DIR__ . '/includes/header.php';

$rows = $pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC')->fetchAll();
?>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
    <h6 class="mb-0 fw-bold">All Enquiries (<?= count($rows) ?>)</h6>
    <a href="<?= ADMIN_URL ?>/enquiries.php?export=csv" class="btn btn-sm btn-success">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
    </a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Date</th>
          <th>Contact</th>
          <th>Type &amp; Source</th>
          <th>Requirement</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="small text-muted text-nowrap"><?= e(formatDate($r['created_at'], 'd M Y, h:i A')) ?></td>
            <td>
              <div class="fw-semibold"><?= e($r['name']) ?></div>
              <div class="small text-muted"><?= e($r['phone']) ?><br><?= e($r['email']) ?></div>
            </td>
            <td>
              <span class="badge bg-primary-subtle text-primary"><?= e($r['customer_type']) ?></span>
              <div class="small text-muted mt-1"><?= e(str_replace('_', ' ', ucfirst($r['enquiry_source']))) ?></div>
              <?php if (!empty($r['product_name'])): ?>
                <div class="small fw-semibold text-dark"><?= e($r['product_name']) ?></div>
              <?php endif; ?>
            </td>
            <td class="small" style="max-width:300px;"><?= e($r['requirement']) ?></td>
            <td>
              <form method="post" class="d-flex gap-1">
                <?= csrfField() ?>
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="enquiry_id" value="<?= (int) $r['id'] ?>">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                  <option value="new" <?= $r['status'] === 'new' ? 'selected' : '' ?>>New</option>
                  <option value="read" <?= $r['status'] === 'read' ? 'selected' : '' ?>>Read</option>
                  <option value="replied" <?= $r['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                </select>
              </form>
            </td>
            <td class="text-end">
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this enquiry?');">
                <?= csrfField() ?>
                <input type="hidden" name="delete_id" value="<?= (int) $r['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No enquiries found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
