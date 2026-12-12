<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if (is_logged_in()) {
    redirect_to(admin_url('dashboard.php'));
}

$identityCookie = 'ALMA_ADMIN_IDENTITY';
$rememberedIdentity = $_COOKIE[$identityCookie] ?? '';
if (!is_string($rememberedIdentity) || strlen($rememberedIdentity) > 760) {
    $rememberedIdentity = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid_request();

    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $remember = ($_POST['remember'] ?? null) === '1';
    if (admin_login_attempt($identity, $password, $remember)) {
        if ($remember || $rememberedIdentity !== '') {
            setcookie($identityCookie, $remember ? $identity : '', [
                'expires' => $remember ? time() + ADMIN_REMEMBER_DAYS * 86400 : time() - 3600,
                'path' => admin_url('login.php'),
                'secure' => auth_remember_secure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        set_flash('success', 'Welcome back.');
        redirect_to(admin_url('dashboard.php'));
    }

    set_flash('danger', 'Invalid login credentials.');
    redirect_to(admin_url('login.php'));
}

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= rtrim((string)BASE_URL, '/') ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= rtrim((string)BASE_URL, '/') ?>/assets/css/admin.css">
</head>
<body class="admin-shell admin-login-page">
  <main class="admin-login-simple">
    <div class="admin-login-brand">
      <a class="admin-auth-mark" href="<?= e(rtrim((string)BASE_URL, '/')) ?>/" aria-label="Back to website">A</a>
      <div>
        <div class="admin-eyebrow">Alma Tech Consults</div>
        <h1>Admin sign in</h1>
        <p>Manage your website, content, and shop.</p>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="identity">Username or Email</label>
        <div class="admin-input-icon">
          <i class="bi bi-person" aria-hidden="true"></i>
          <input id="identity" type="text" name="identity" class="form-control" autocomplete="username" value="<?= e($rememberedIdentity) ?>" required>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="adminPassword">Password</label>
        <div class="admin-input-icon admin-password-field">
          <i class="bi bi-key" aria-hidden="true"></i>
          <input id="adminPassword" type="password" name="password" class="form-control" autocomplete="current-password" required>
          <button type="button" class="admin-password-toggle" id="toggleAdminPassword" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-4 gap-2">
        <label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="remember" value="1"<?= $rememberedIdentity !== '' ? ' checked' : '' ?>><span class="form-check-label">Remember me</span></label>
        <a class="admin-forgot-link" href="<?= e(ADMIN_URL . 'forgot_password.php') ?>">Forgot password?</a>
      </div>

      <button class="btn btn-primary w-100 admin-auth-submit" type="submit"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in</button>
    </form>

    <div class="admin-auth-back"><a href="<?= e(rtrim((string)BASE_URL, '/')) ?>/"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to website</a></div>
  </main>

  <script>
    document.getElementById('toggleAdminPassword')?.addEventListener('click', function () {
      const input = document.getElementById('adminPassword');
      const visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      this.setAttribute('aria-pressed', String(!visible));
      this.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
      this.innerHTML = '<i class="bi bi-eye' + (visible ? '' : '-slash') + '" aria-hidden="true"></i>';
    });
  </script>
</body>
</html>
