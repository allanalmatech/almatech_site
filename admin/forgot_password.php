<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid_request();
    set_flash('info', 'Please contact your site administrator to reset your admin password.');
    redirect_to(admin_url('forgot_password.php'));
}

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Forgot Password | Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= rtrim((string)BASE_URL, '/') ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= rtrim((string)BASE_URL, '/') ?>/assets/css/admin.css">
</head>
<body class="admin-shell admin-auth-shell">
  <main class="admin-auth-form admin-auth-card admin-auth-card-single">
    <div class="admin-auth-heading">
      <div>
        <div class="admin-eyebrow">Account access</div>
        <h1>Forgot your password?</h1>
        <p>For security, password resets are handled by your site administrator.</p>
      </div>
      <span class="admin-auth-icon"><i class="bi bi-key"></i></span>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="admin-reset-note"><i class="bi bi-shield-lock"></i><span>Ask an administrator to update your password from the admin user management screen.</span></div>
    <a class="btn btn-primary w-100 admin-auth-submit" href="<?= h(ADMIN_URL . 'login.php') ?>"><i class="bi bi-arrow-left"></i> Back to sign in</a>
    <div class="admin-auth-back"><a href="<?= h(rtrim((string)BASE_URL, '/')) ?>/"><i class="bi bi-house"></i> Back to website</a></div>
  </main>
</body>
</html>
