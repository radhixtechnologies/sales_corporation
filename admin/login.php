<?php
require_once __DIR__ . '/includes/auth.php';

if (isAdminLoggedIn()) {
    redirect(ADMIN_URL . '/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username/email and password.';
    } else {
        $res = attemptAdminLogin($username, $password);
        if ($res['success']) {
            setFlash('success', 'Welcome back to the Admin Panel!');
            redirect(ADMIN_URL . '/index.php');
        }
        $error = $res['error'];
    }
}

$settings = getSiteSettings();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | <?= e($settings['company_name'] ?? APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #0b3c5d 0%, #1d5f8a 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .login-card {
      max-width: 420px;
      width: 100%;
      border: 0;
      border-radius: 14px;
      box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
    }
  </style>
</head>
<body>
  <div class="card login-card">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <?php if (!empty($settings['logo'])): ?>
          <img src="<?= e(mediaUrl($settings['logo'])) ?>" alt="<?= imgAlt($settings['logo_alt'] ?? '', $settings['company_name'] ?? APP_NAME) ?>" class="img-fluid mb-3" style="max-height:64px;width:auto;">
        <?php else: ?>
          <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mb-3" style="width:60px;height:60px;">
            <i class="bi bi-shield-lock fs-2"></i>
          </div>
        <?php endif; ?>
        <h4 class="fw-bold mb-1"><?= e($settings['company_name'] ?? APP_NAME) ?></h4>
        <p class="text-muted small mb-0">Sign in to manage website content & enquiries</p>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> py-2 small"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrfField() ?>
        <div class="mb-3">
          <label class="form-label fw-semibold small">Username or Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold small">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-key"></i></span>
            <input type="password" name="password" class="form-control" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
      </form>

      <div class="text-center mt-4">
        <a href="<?= BASE_URL ?>/" class="text-decoration-none small text-muted">
          <i class="bi bi-arrow-left me-1"></i> Back to Website
        </a>
      </div>
    </div>
  </div>
</body>
</html>
