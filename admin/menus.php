<?php
$pageTitle = 'Menu Manager';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

handleStandardToggleAndDelete('menus', 'menus.php');

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$editRow = null;
$error = '';

if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM menus WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $editRow = $stmt->fetch();
}

$parentOptions = $pdo->query('SELECT id, title FROM menus WHERE parent_id IS NULL ORDER BY sort_order ASC, id ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_menu'])) {
    requireCsrf();
    $parentId  = !empty($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;
    $title     = trim($_POST['title'] ?? '');
    $url       = trim($_POST['url'] ?? '');
    $target    = ($_POST['target'] ?? '_self') === '_blank' ? '_blank' : '_self';
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    if ($title === '') {
        $error = 'Menu Title is required.';
    } else {
        if ($editRow) {
            if ($parentId === (int) $editRow['id']) {
                $parentId = null;
            }
            $stmt = $pdo->prepare('UPDATE menus SET parent_id=:pid, title=:t, url=:u, target=:tg, sort_order=:so, is_active=:act WHERE id=:id');
            $stmt->execute([':pid' => $parentId, ':t' => $title, ':u' => $url, ':tg' => $target, ':so' => $sortOrder, ':act' => $isActive, ':id' => $editRow['id']]);
            setFlash('success', 'Menu item updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO menus (parent_id, title, url, target, sort_order, is_active) VALUES (:pid, :t, :u, :tg, :so, :act)');
            $stmt->execute([':pid' => $parentId, ':t' => $title, ':u' => $url, ':tg' => $target, ':so' => $sortOrder, ':act' => $isActive]);
            setFlash('success', 'Menu item added.');
        }
        redirect(ADMIN_URL . '/menus.php');
    }
}

$rows = $pdo->query('SELECT m.*, p.title AS parent_title FROM menus m LEFT JOIN menus p ON p.id = m.parent_id ORDER BY COALESCE(m.parent_id, m.id), m.parent_id IS NOT NULL, m.sort_order ASC')->fetchAll();
?>

<?php if ($action === 'add' || $editRow): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold"><?= $editRow ? 'Edit Menu Item' : 'Add Menu Item' ?></h6>
      <a href="<?= ADMIN_URL ?>/menus.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="save_menu" value="1">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label fw-semibold">Title *</label><input type="text" name="title" class="form-control" value="<?= e($_POST['title'] ?? $editRow['title'] ?? '') ?>" required></div>
          <div class="col-md-4"><label class="form-label fw-semibold">URL / Slug</label><input type="text" name="url" class="form-control" placeholder="e.g. about-us or https://..." value="<?= e($_POST['url'] ?? $editRow['url'] ?? '') ?>"></div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Parent Menu</label>
            <select name="parent_id" class="form-select">
              <option value="">-- Top Level --</option>
              <?php foreach ($parentOptions as $po): ?>
                <option value="<?= (int) $po['id'] ?>" <?= ((int) ($_POST['parent_id'] ?? $editRow['parent_id'] ?? 0) === (int) $po['id']) ? 'selected' : '' ?>><?= e($po['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Target</label>
            <select name="target" class="form-select">
              <option value="_self" <?= (($_POST['target'] ?? $editRow['target'] ?? '_self') === '_self') ? 'selected' : '' ?>>Same Tab</option>
              <option value="_blank" <?= (($_POST['target'] ?? $editRow['target'] ?? '') === '_blank') ? 'selected' : '' ?>>New Tab</option>
            </select>
          </div>
          <div class="col-md-3"><label class="form-label fw-semibold">Sort Order</label><input type="number" name="sort_order" class="form-control" value="<?= e((string) ($_POST['sort_order'] ?? $editRow['sort_order'] ?? 0)) ?>"></div>
          <div class="col-md-3 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= (!isset($_POST['save_menu']) ? ($editRow['is_active'] ?? 1) : isset($_POST['is_active'])) ? 'checked' : '' ?>><label class="form-check-label" for="isActive">Active</label></div></div>
          <div class="col-12"><button type="submit" class="btn btn-primary">Save Menu Item</button></div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
      <h6 class="mb-0 fw-bold">Navigation Menu</h6>
      <a href="<?= ADMIN_URL ?>/menus.php?action=add" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Menu Item</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Title</th><th>Parent</th><th>URL</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int) $r['sort_order'] ?></td>
              <td class="fw-semibold"><?= $r['parent_id'] ? '&mdash; ' : '' ?><?= e($r['title']) ?></td>
              <td class="small text-muted"><?= e($r['parent_title'] ?? 'Top Level') ?></td>
              <td><code><?= e($r['url'] ?: '/') ?></code></td>
              <td><?= renderStatusBadge((int) $r['is_active']) ?></td>
              <td class="text-end"><?= renderActionButtons((int) $r['id'], (int) $r['is_active'], ADMIN_URL . '/menus.php?action=edit&id=' . $r['id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
