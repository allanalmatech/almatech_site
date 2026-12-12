<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if (is_logged_in()) {
    redirect_to(admin_url('dashboard.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid_request();

    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (admin_login_attempt($identity, $password, !empty($_POST['remember']))) {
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
<body class="admin-shell admin-auth-shell">
    <main class="admin-auth-card">
      <section class="admin-auth-aside">
        <a class="admin-auth-mark" href="<?= h(rtrim((string)BASE_URL, '/')) ?>/" aria-label="Back to website">A</a>
        <div class="admin-auth-kicker"><i class="bi bi-shield-check"></i> Secure workspace</div>
        <h1>Welcome back.</h1>
        <p>Manage your website, services, projects, content, and shop from one focused workspace.</p>
        <div class="admin-auth-points">
          <span><i class="bi bi-check2-circle"></i> Content and shop management</span>
          <span><i class="bi bi-check2-circle"></i> Clear, role-aware access</span>
        </div>
      </section>
      <section class="admin-auth-form">
        <div class="admin-auth-heading">
          <div>
            <div class="admin-eyebrow">Alma Tech Consults</div>
            <h2>Sign in to admin</h2>
            <p>Use your administrator credentials to continue.</p>
          </div>
          <span class="admin-auth-icon"><i class="bi bi-arrow-up-right"></i></span>
        </div>
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="identity">Username or Email</label>
                <div class="admin-input-icon"><i class="bi bi-person"></i><input id="identity" type="text" name="identity" class="form-control" autocomplete="username" required></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="adminPassword">Password</label>
                <div class="admin-input-icon admin-password-field"><i class="bi bi-key"></i><input id="adminPassword" type="password" name="password" class="form-control" autocomplete="current-password" required><button type="button" class="admin-password-toggle" id="toggleAdminPassword" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye"></i></button></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4 gap-2">
              <label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="remember" value="1"><span class="form-check-label">Remember me</span></label>
              <a class="admin-forgot-link" href="<?= h(ADMIN_URL . 'forgot_password.php') ?>">Forgot password?</a>
            </div>
            <button class="btn btn-primary w-100 admin-auth-submit" type="submit"><i class="bi bi-box-arrow-in-right"></i> Sign in</button>
        </form>
        <div class="admin-auth-back"><a href="<?= h(rtrim((string)BASE_URL, '/')) ?>/"><i class="bi bi-arrow-left"></i> Back to website</a></div>
      </section>
    </main>
    <script>
      document.getElementById('toggleAdminPassword')?.addEventListener('click', function () {
        const input = document.getElementById('adminPassword');
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        this.setAttribute('aria-pressed', String(!visible));
        this.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
        this.innerHTML = '<i class="bi bi-eye' + (visible ? '' : '-slash') + '"></i>';
      });
    </script>
</body>
</html>
