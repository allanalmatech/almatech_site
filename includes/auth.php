<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

function auth_uses_admins_table(): bool
{
    static $usesAdmins = null;

    if ($usesAdmins !== null) {
        return $usesAdmins;
    }

    try {
        $stmt = db()->query("SHOW TABLES LIKE 'admins'");
        $usesAdmins = (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        $usesAdmins = false;
    }

    return $usesAdmins;
}

function ensure_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

const ADMIN_REMEMBER_COOKIE = 'ALMA_ADMIN_REMEMBER';
const ADMIN_REMEMBER_DAYS = 30;

function auth_remember_table_ready(): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;

    try {
        db()->exec("CREATE TABLE IF NOT EXISTS admin_remember_tokens (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            selector CHAR(32) NOT NULL,
            token_hash CHAR(64) NOT NULL,
            admin_id INT NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_admin_remember_selector (selector),
            KEY idx_admin_remember_admin (admin_id),
            KEY idx_admin_remember_expiry (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $ready = true;
    } catch (Throwable $e) {
        error_log('[auth] remember-me table unavailable: ' . $e->getMessage());
        $ready = false;
    }
    return $ready;
}

function auth_remember_cookie_path(): string
{
    $base = trim((string)BASE_URL, '/');
    return $base === '' ? '/' : '/' . $base . '/';
}

function auth_remember_secure(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function clear_admin_remember_cookie(): void
{
    setcookie(ADMIN_REMEMBER_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => auth_remember_cookie_path(),
        'secure' => auth_remember_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[ADMIN_REMEMBER_COOKIE]);
}

function revoke_admin_remember_token(): void
{
    if (!auth_remember_table_ready()) return;
    $parts = explode(':', (string)($_COOKIE[ADMIN_REMEMBER_COOKIE] ?? ''), 2);
    if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{32}$/', $parts[0])) return;

    $stmt = db()->prepare('DELETE FROM admin_remember_tokens WHERE selector = :selector');
    $stmt->execute([':selector' => $parts[0]]);
}

function issue_admin_remember_token(int $adminId): void
{
    if (!auth_remember_table_ready()) return;
    revoke_admin_remember_token();

    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + (ADMIN_REMEMBER_DAYS * 86400));
    $stmt = db()->prepare('INSERT INTO admin_remember_tokens (selector, token_hash, admin_id, expires_at) VALUES (:selector, :token_hash, :admin_id, :expires_at)');
    $stmt->execute([
        ':selector' => $selector,
        ':token_hash' => hash('sha256', $validator),
        ':admin_id' => $adminId,
        ':expires_at' => $expiresAt,
    ]);

    setcookie(ADMIN_REMEMBER_COOKIE, $selector . ':' . $validator, [
        'expires' => strtotime($expiresAt),
        'path' => auth_remember_cookie_path(),
        'secure' => auth_remember_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function restore_admin_remembered_login(): void
{
    ensure_session();
    if (is_logged_in_without_remember()) return;

    $parts = explode(':', (string)($_COOKIE[ADMIN_REMEMBER_COOKIE] ?? ''), 2);
    if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{32}$/', $parts[0]) || !preg_match('/^[a-f0-9]{64}$/', $parts[1])) return;
    if (!auth_remember_table_ready()) return;

    $stmt = db()->prepare('SELECT token_hash, admin_id FROM admin_remember_tokens WHERE selector = :selector AND expires_at > NOW() LIMIT 1');
    $stmt->execute([':selector' => $parts[0]]);
    $token = $stmt->fetch();
    if (!$token || !hash_equals((string)$token['token_hash'], hash('sha256', $parts[1]))) {
        revoke_admin_remember_token();
        clear_admin_remember_cookie();
        return;
    }

    $adminId = (int)$token['admin_id'];
    if (auth_uses_admins_table()) {
        $stmt = db()->prepare('SELECT id, username, full_name, email, role FROM admins WHERE id = :id AND status = 1 LIMIT 1');
        $stmt->execute([':id' => $adminId]);
        $admin = $stmt->fetch();
    } else {
        $stmt = db()->prepare('SELECT id, name, email, role FROM admin_users WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $adminId]);
        $row = $stmt->fetch();
        $admin = $row ? ['id' => $row['id'], 'username' => $row['email'], 'full_name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']] : null;
    }

    if (!$admin) {
        revoke_admin_remember_token();
        clear_admin_remember_cookie();
        return;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin'] = [
        'id' => (int)$admin['id'],
        'name' => (string)($admin['full_name'] ?? $admin['name'] ?? $admin['username'] ?? 'Admin'),
        'email' => (string)($admin['email'] ?? ''),
        'role' => (string)($admin['role'] ?? 'admin'),
    ];

    $stmt = db()->prepare('DELETE FROM admin_remember_tokens WHERE selector = :selector');
    $stmt->execute([':selector' => $parts[0]]);
    issue_admin_remember_token((int)$admin['id']);
}

function is_logged_in_without_remember(): bool
{
    return !empty($_SESSION['admin_id']) || !empty($_SESSION['admin']['id']);
}

function is_logged_in(): bool
{
    ensure_session();
    if (!is_logged_in_without_remember()) {
        restore_admin_remembered_login();
    }
    return is_logged_in_without_remember();
}

function current_admin()
{
    ensure_session();
    if (!is_logged_in()) {
        return null;
    }

    $sessionAdminId = (int)($_SESSION['admin_id'] ?? $_SESSION['admin']['id'] ?? 0);
    if ($sessionAdminId <= 0) {
        return null;
    }

    if (auth_uses_admins_table()) {
        $stmt = db()->prepare('SELECT id, username, full_name, email, role FROM admins WHERE id = :id AND status = 1 LIMIT 1');
        $stmt->execute([':id' => $sessionAdminId]);
        $admin = $stmt->fetch();
    } else {
        $stmt = db()->prepare('SELECT id, name, email, role FROM admin_users WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $sessionAdminId]);
        $row = $stmt->fetch();
        $admin = $row ? [
            'id' => (int)$row['id'],
            'username' => (string)$row['email'],
            'full_name' => (string)$row['name'],
            'email' => (string)$row['email'],
            'role' => (string)$row['role'],
        ] : null;
    }

    return $admin ?: null;
}

function require_admin_login()
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect_to(admin_url('login.php'));
    }
}

function admin_login_attempt(string $usernameOrEmail, string $password, bool $remember = false): bool
{
    $usernameOrEmail = trim($usernameOrEmail);
    if ($usernameOrEmail === '' || $password === '') {
        return false;
    }

    if (auth_uses_admins_table()) {
        $stmt = db()->prepare('SELECT * FROM admins WHERE status = 1 AND (username = :identity_username OR email = :identity_email) LIMIT 1');
        $stmt->execute([
            ':identity_username' => $usernameOrEmail,
            ':identity_email' => $usernameOrEmail,
        ]);
        $admin = $stmt->fetch();
    } else {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE is_active = 1 AND (email = :identity_email OR name = :identity_name) LIMIT 1');
        $stmt->execute([
            ':identity_email' => $usernameOrEmail,
            ':identity_name' => $usernameOrEmail,
        ]);
        $admin = $stmt->fetch();
    }

    if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin'] = [
        'id' => (int)$admin['id'],
        'name' => (string)($admin['full_name'] ?? $admin['name'] ?? $admin['username'] ?? 'Admin'),
        'email' => (string)($admin['email'] ?? ''),
        'role' => (string)($admin['role'] ?? 'admin'),
    ];

    if ($remember) {
        issue_admin_remember_token((int)$admin['id']);
    } else {
        revoke_admin_remember_token();
        clear_admin_remember_cookie();
    }

    if (auth_uses_admins_table()) {
        $update = db()->prepare('UPDATE admins SET last_login = NOW() WHERE id = :id');
        $update->execute([':id' => (int)$admin['id']]);
    }

    return true;
}

function admin_logout()
{
    ensure_session();
    revoke_admin_remember_token();
    clear_admin_remember_cookie();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();
}
