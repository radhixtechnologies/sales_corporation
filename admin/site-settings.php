<?php
$pageTitle = 'Site Settings & Appearance';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/crud_helpers.php';

$pdo = getDB();
$settings = $pdo->query('SELECT * FROM site_settings WHERE id = 1')->fetch() ?: [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    requireCsrf();

    $logoRes = processImageField('logo', 'logo_alt', 'settings', $settings['logo'] ?? null, false);
    $favPath = $settings['favicon'] ?? null;
    if (!empty($_FILES['favicon']['name'])) {
        $fup = handleImageUpload($_FILES['favicon'], 'settings');
        if (!$fup['success']) {
            $error = $fup['error'];
        } else {
            deleteUploadedFile($favPath);
            $favPath = $fup['path'];
        }
    }

    if ($error === '' && $logoRes['error']) {
        $error = $logoRes['error'];
    }

    if ($error === '') {
        $stmt = $pdo->prepare('UPDATE site_settings SET
            company_name=:cn, tagline=:tg, logo=:lg, logo_alt=:la, favicon=:fv,
            primary_color=:pc, secondary_color=:sc, accent_color=:ac, quote_btn_text=:qbt,
            primary_phone=:pp, secondary_phone=:sp, primary_email=:pe, support_email=:se, timing_short=:ts,
            footer_about=:fa, copyright_text=:ct,
            facebook_url=:fb, instagram_url=:ig, linkedin_url=:li, youtube_url=:yt, twitter_url=:tw, whatsapp_number=:wa,
            cta_title=:ctat, cta_subtitle=:ctas, cta_button_text=:ctab, cta_button_link=:ctal,
            home_services_eyebrow=:hse, home_services_title=:hst,
            home_why_eyebrow=:hwe, home_why_title=:hwt,
            home_projects_eyebrow=:hpe, home_projects_title=:hpt,
            home_blogs_eyebrow=:hbe, home_blogs_title=:hbt,
            home_clients_eyebrow=:hce, home_clients_title=:hct,
            home_tieups_eyebrow=:hte, home_tieups_title=:htt,
            default_meta_title=:dmt, default_meta_description=:dmd
            WHERE id = 1');
        $stmt->execute([
            ':cn'  => trim($_POST['company_name'] ?? ''),
            ':tg'  => trim($_POST['tagline'] ?? ''),
            ':lg'  => $logoRes['path'],
            ':la'  => $logoRes['alt'] ?: trim($_POST['company_name'] ?? 'Company Logo'),
            ':fv'  => $favPath,
            ':pc'  => trim($_POST['primary_color'] ?? '#0b3c5d'),
            ':sc'  => trim($_POST['secondary_color'] ?? '#1d5f8a'),
            ':ac'  => trim($_POST['accent_color'] ?? '#f59e0b'),
            ':qbt' => trim($_POST['quote_btn_text'] ?? 'Get Quote'),
            ':pp'  => trim($_POST['primary_phone'] ?? ''),
            ':sp'  => trim($_POST['secondary_phone'] ?? ''),
            ':pe'  => trim($_POST['primary_email'] ?? ''),
            ':se'  => trim($_POST['support_email'] ?? ''),
            ':ts'  => trim($_POST['timing_short'] ?? ''),
            ':fa'  => trim($_POST['footer_about'] ?? ''),
            ':ct'  => trim($_POST['copyright_text'] ?? ''),
            ':fb'  => trim($_POST['facebook_url'] ?? ''),
            ':ig'  => trim($_POST['instagram_url'] ?? ''),
            ':li'  => trim($_POST['linkedin_url'] ?? ''),
            ':yt'  => trim($_POST['youtube_url'] ?? ''),
            ':tw'  => trim($_POST['twitter_url'] ?? ''),
            ':wa'  => trim($_POST['whatsapp_number'] ?? ''),
            ':ctat' => trim($_POST['cta_title'] ?? ''),
            ':ctas' => trim($_POST['cta_subtitle'] ?? ''),
            ':ctab' => trim($_POST['cta_button_text'] ?? ''),
            ':ctal' => trim($_POST['cta_button_link'] ?? ''),
            ':hse' => trim($_POST['home_services_eyebrow'] ?? 'What We Supply'),
            ':hst' => trim($_POST['home_services_title'] ?? 'Products & Engineering Services'),
            ':hwe' => trim($_POST['home_why_eyebrow'] ?? 'Our Advantage'),
            ':hwt' => trim($_POST['home_why_title'] ?? 'Why Choose Us'),
            ':hpe' => trim($_POST['home_projects_eyebrow'] ?? 'Proven Execution'),
            ':hpt' => trim($_POST['home_projects_title'] ?? 'Our Projects'),
            ':hbe' => trim($_POST['home_blogs_eyebrow'] ?? 'Knowledge Center'),
            ':hbt' => trim($_POST['home_blogs_title'] ?? 'Latest Blogs & Insights'),
            ':hce' => trim($_POST['home_clients_eyebrow'] ?? 'Who Trusts Us'),
            ':hct' => trim($_POST['home_clients_title'] ?? 'Our Trusted Clients'),
            ':hte' => trim($_POST['home_tieups_eyebrow'] ?? 'Authorized Alliances'),
            ':htt' => trim($_POST['home_tieups_title'] ?? 'Company Tie-Ups'),
            ':dmt' => trim($_POST['default_meta_title'] ?? ''),
            ':dmd' => trim($_POST['default_meta_description'] ?? ''),
        ]);
        setFlash('success', 'Website settings & appearance updated.');
        redirect(ADMIN_URL . '/site-settings.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    requireCsrf();
    $curr = $_POST['current_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';
    $conf = $_POST['confirm_password'] ?? '';

    $adm = $pdo->prepare('SELECT * FROM admins WHERE id = :id');
    $adm->execute([':id' => $_SESSION['admin_id']]);
    $row = $adm->fetch();

    if (!$row || !password_verify($curr, $row['password_hash'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($new !== $conf) {
        $error = 'New password and confirmation do not match.';
    } else {
        $upd = $pdo->prepare('UPDATE admins SET password_hash = :ph WHERE id = :id');
        $upd->execute([':ph' => password_hash($new, PASSWORD_BCRYPT), ':id' => $row['id']]);
        setFlash('success', 'Admin password updated.');
        redirect(ADMIN_URL . '/site-settings.php');
    }
}
?>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data">
  <?= csrfField() ?>
  <input type="hidden" name="save_settings" value="1">

  <ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabBrand" type="button"><i class="bi bi-palette me-1"></i>Branding &amp; Colors</button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabContact" type="button"><i class="bi bi-telephone me-1"></i>Top Bar &amp; Social</button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabHome" type="button"><i class="bi bi-house-gear me-1"></i>Home Headings &amp; CTA</button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabFooter" type="button"><i class="bi bi-layout-text-window-reverse me-1"></i>Footer &amp; SEO</button></li>
  </ul>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body tab-content p-4">

      <!-- Tab 1: Branding & Colors -->
      <div class="tab-pane fade show active" id="tabBrand">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Company Name *</label><input type="text" name="company_name" class="form-control" value="<?= e($settings['company_name'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Tagline</label><input type="text" name="tagline" class="form-control" value="<?= e($settings['tagline'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Website Logo</label><input type="file" name="logo" class="form-control" accept="image/*"><?php if (!empty($settings['logo'])): ?><img src="<?= e(mediaUrl($settings['logo'])) ?>" alt="<?= imgAlt($settings['logo_alt'] ?? '', $settings['company_name'] ?? 'Logo') ?>" class="table-thumb mt-2"><?php endif; ?></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Logo Alt Text *</label><input type="text" name="logo_alt" class="form-control" value="<?= e($settings['logo_alt'] ?? '') ?>" required></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Favicon</label><input type="file" name="favicon" class="form-control" accept="image/*"></div>

          <div class="col-12"><hr><h6 class="fw-bold mb-0">Theme Colors &amp; Header Button</h6></div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Primary Color</label>
            <input type="color" name="primary_color" class="form-control form-control-color w-100" value="<?= e($settings['primary_color'] ?? '#0b3c5d') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Secondary Color</label>
            <input type="color" name="secondary_color" class="form-control form-control-color w-100" value="<?= e($settings['secondary_color'] ?? '#1d5f8a') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Accent Color</label>
            <input type="color" name="accent_color" class="form-control form-control-color w-100" value="<?= e($settings['accent_color'] ?? '#f59e0b') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Header Button Text</label>
            <input type="text" name="quote_btn_text" class="form-control" value="<?= e($settings['quote_btn_text'] ?? 'Get Quote') ?>">
          </div>
        </div>
      </div>

      <!-- Tab 2: Contact & Social -->
      <div class="tab-pane fade" id="tabContact">
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label fw-semibold">Primary Phone</label><input type="text" name="primary_phone" class="form-control" value="<?= e($settings['primary_phone'] ?? '') ?>"></div>
          <div class="col-md-3"><label class="form-label fw-semibold">Secondary Phone</label><input type="text" name="secondary_phone" class="form-control" value="<?= e($settings['secondary_phone'] ?? '') ?>"></div>
          <div class="col-md-3"><label class="form-label fw-semibold">Primary Email</label><input type="email" name="primary_email" class="form-control" value="<?= e($settings['primary_email'] ?? '') ?>"></div>
          <div class="col-md-3"><label class="form-label fw-semibold">Support Email</label><input type="email" name="support_email" class="form-control" value="<?= e($settings['support_email'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Top Bar Timing Text</label><input type="text" name="timing_short" class="form-control" value="<?= e($settings['timing_short'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">WhatsApp Number (digits)</label><input type="text" name="whatsapp_number" class="form-control" value="<?= e($settings['whatsapp_number'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Facebook URL</label><input type="url" name="facebook_url" class="form-control" value="<?= e($settings['facebook_url'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">Instagram URL</label><input type="url" name="instagram_url" class="form-control" value="<?= e($settings['instagram_url'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label fw-semibold">LinkedIn URL</label><input type="url" name="linkedin_url" class="form-control" value="<?= e($settings['linkedin_url'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">YouTube URL</label><input type="url" name="youtube_url" class="form-control" value="<?= e($settings['youtube_url'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Twitter / X URL</label><input type="url" name="twitter_url" class="form-control" value="<?= e($settings['twitter_url'] ?? '') ?>"></div>
        </div>
      </div>

      <!-- Tab 3: Home Headings & CTA -->
      <div class="tab-pane fade" id="tabHome">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label fw-semibold">Services Eyebrow</label><input type="text" name="home_services_eyebrow" class="form-control" value="<?= e($settings['home_services_eyebrow'] ?? 'What We Supply') ?>"></div>
          <div class="col-md-8"><label class="form-label fw-semibold">Services Section Title</label><input type="text" name="home_services_title" class="form-control" value="<?= e($settings['home_services_title'] ?? 'Products & Engineering Services') ?>"></div>

          <div class="col-md-4"><label class="form-label fw-semibold">Why Choose Us Eyebrow</label><input type="text" name="home_why_eyebrow" class="form-control" value="<?= e($settings['home_why_eyebrow'] ?? 'Our Advantage') ?>"></div>
          <div class="col-md-8"><label class="form-label fw-semibold">Why Choose Us Title</label><input type="text" name="home_why_title" class="form-control" value="<?= e($settings['home_why_title'] ?? 'Why Choose Us') ?>"></div>

          <div class="col-md-4"><label class="form-label fw-semibold">Projects Eyebrow</label><input type="text" name="home_projects_eyebrow" class="form-control" value="<?= e($settings['home_projects_eyebrow'] ?? 'Proven Execution') ?>"></div>
          <div class="col-md-8"><label class="form-label fw-semibold">Projects Section Title</label><input type="text" name="home_projects_title" class="form-control" value="<?= e($settings['home_projects_title'] ?? 'Our Projects') ?>"></div>

          <div class="col-md-4"><label class="form-label fw-semibold">Blogs Eyebrow</label><input type="text" name="home_blogs_eyebrow" class="form-control" value="<?= e($settings['home_blogs_eyebrow'] ?? 'Knowledge Center') ?>"></div>
          <div class="col-md-8"><label class="form-label fw-semibold">Blogs Section Title</label><input type="text" name="home_blogs_title" class="form-control" value="<?= e($settings['home_blogs_title'] ?? 'Latest Blogs & Insights') ?>"></div>

          <div class="col-md-4"><label class="form-label fw-semibold">Clients Eyebrow</label><input type="text" name="home_clients_eyebrow" class="form-control" value="<?= e($settings['home_clients_eyebrow'] ?? 'Who Trusts Us') ?>"></div>
          <div class="col-md-8"><label class="form-label fw-semibold">Clients Section Title</label><input type="text" name="home_clients_title" class="form-control" value="<?= e($settings['home_clients_title'] ?? 'Our Trusted Clients') ?>"></div>

          <div class="col-md-4"><label class="form-label fw-semibold">Tie-Ups Eyebrow</label><input type="text" name="home_tieups_eyebrow" class="form-control" value="<?= e($settings['home_tieups_eyebrow'] ?? 'Authorized Alliances') ?>"></div>
          <div class="col-md-8"><label class="form-label fw-semibold">Tie-Ups Section Title</label><input type="text" name="home_tieups_title" class="form-control" value="<?= e($settings['home_tieups_title'] ?? 'Company Tie-Ups') ?>"></div>

          <div class="col-12"><hr><h6 class="fw-bold mb-0">Call-To-Action Band</h6></div>
          <div class="col-md-6"><label class="form-label fw-semibold">CTA Title</label><input type="text" name="cta_title" class="form-control" value="<?= e($settings['cta_title'] ?? '') ?>"></div>
          <div class="col-md-3"><label class="form-label fw-semibold">CTA Button Text</label><input type="text" name="cta_button_text" class="form-control" value="<?= e($settings['cta_button_text'] ?? '') ?>"></div>
          <div class="col-md-3"><label class="form-label fw-semibold">CTA Button Link</label><input type="text" name="cta_button_link" class="form-control" value="<?= e($settings['cta_button_link'] ?? '') ?>"></div>
          <div class="col-12"><label class="form-label fw-semibold">CTA Subtitle</label><input type="text" name="cta_subtitle" class="form-control" value="<?= e($settings['cta_subtitle'] ?? '') ?>"></div>
        </div>
      </div>

      <!-- Tab 4: Footer & SEO -->
      <div class="tab-pane fade" id="tabFooter">
        <div class="row g-3">
          <div class="col-12"><label class="form-label fw-semibold">Footer About Text</label><textarea name="footer_about" class="form-control" rows="3"><?= e($settings['footer_about'] ?? '') ?></textarea></div>
          <div class="col-12"><label class="form-label fw-semibold">Copyright Text</label><input type="text" name="copyright_text" class="form-control" value="<?= e($settings['copyright_text'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Default Meta Title (SEO)</label><input type="text" name="default_meta_title" class="form-control" value="<?= e($settings['default_meta_title'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Default Meta Description (SEO)</label><input type="text" name="default_meta_description" class="form-control" value="<?= e($settings['default_meta_description'] ?? '') ?>"></div>
        </div>
      </div>

    </div>
    <div class="card-footer bg-white py-3">
      <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> Save All Settings</button>
    </div>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">Change Admin Password</h6></div>
  <div class="card-body">
    <form method="post" class="row g-3">
      <?= csrfField() ?>
      <input type="hidden" name="change_password" value="1">
      <div class="col-md-4"><label class="form-label fw-semibold">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label fw-semibold">New Password (min 8 chars)</label><input type="password" name="new_password" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label fw-semibold">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
      <div class="col-12"><button type="submit" class="btn btn-outline-primary">Update Password</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
