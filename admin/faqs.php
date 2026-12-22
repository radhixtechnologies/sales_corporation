<?php
$pageTitle = 'FAQs';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('faqs', 'faqs.php');

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM faqs WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_faq'])) {
    requireCsrf();
    $question  = trim($_POST['question'] ?? '');
    $rawAnswer = $_POST['answer'] ?? '';
    $category  = trim($_POST['category'] ?? 'General');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    if ($question === '' || trim(strip_tags($rawAnswer)) === '') {
        $error = 'Question and Answer are required.';
    } elseif (!ckeImagesHaveAlt($rawAnswer)) {
        $error = 'Every image inside CKEditor content must have Alt Text.';
    } else {
        $cleanAns = sanitizeHtml($rawAnswer);
        if ($editRow) {
            $stmt = $pdo->prepare('UPDATE faqs SET question=:q, answer=:a, category=:c, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':q' => $question, ':a' => $cleanAns, ':c' => $category, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'FAQ updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO faqs (question, answer, category, sort_order, is_active) VALUES (:q, :a, :c, :so, :act)');
            $stmt->execute([':q' => $question, ':a' => $cleanAns, ':c' => $category, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'FAQ added.');
        }
        redirect(ADMIN_URL . '/faqs.php');
    }
}

$rows = $pdo->query('SELECT * FROM faqs ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit FAQ' : 'Add FAQ' ?></h6>
      <a href="<?= ADMIN_URL ?>/faqs.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="save_faq" value="1">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Question *</label><input type="text" name="question" class="form-control" value="<?= e($_POST['question'] ?? $editRow['question'] ?? '') ?>" required></div>
          <div class="col-md-3"><label class="form-label fw-semibold">Category</label><input type="text" name="category" class="form-control" value="<?= e($_POST['category'] ?? $editRow['category'] ?? 'General') ?>"></div>
          <div class="col-md-1"><label class="form-label fw-semibold">Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_faq']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
          <div class="col-12"><label class="form-label fw-semibold">Answer (CKEditor 5) *</label><textarea name="answer" class="form-control ckeditor" rows="6"><?= e($_POST['answer'] ?? $editRow['answer'] ?? '') ?></textarea></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save FAQ</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Frequently Asked Questions</h6>
      <a href="<?= ADMIN_URL ?>/faqs.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add FAQ</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Question</th><th>Category</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td class="fw-semibold"><?= e($r['question']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($r['category']) ?></span></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/faqs.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
