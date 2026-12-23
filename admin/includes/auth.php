<?php
/**
 * Admin Authentication & Session Guard
 */

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/sanitizer.php';
require_once __DIR__ . '/../../includes/upload.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isAdminLoggedIn()) {
    register_shutdown_function('clearPublicCache');
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function requireAdminLogin(): void
{
    if (!isAdminLoggedIn()) {
        setFlash('warning', 'Please sign in to access the admin panel.');
        redirect(ADMIN_URL . '/login.php');
    }
}

function currentAdmin(): ?array
{
    if (!isAdminLoggedIn()) {
        return null;
    }
    return [
        'id'       => $_SESSION['admin_id'],
        'name'     => $_SESSION['admin_name'] ?? 'Admin',
        'username' => $_SESSION['admin_username'],
        'email'    => $_SESSION['admin_email'] ?? '',
        'role'     => $_SESSION['admin_role'] ?? 'admin',
    ];
}

function attemptAdminLogin(string $usernameOrEmail, string $password): array
{
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'lock_until' => 0];
    if ($attempts['lock_until'] > time()) {
        $wait = (int) ceil(($attempts['lock_until'] - time()) / 60);
        return ['success' => false, 'error' => "Too many failed attempts. Please wait {$wait} minute(s)."];
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE (username = :u OR email = :e) AND is_active = 1 LIMIT 1');
    $stmt->execute([':u' => $usernameOrEmail, ':e' => $usernameOrEmail]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        $attempts['count']++;
        if ($attempts['count'] >= 5) {
            $attempts['lock_until'] = time() + 300; // 5 min lockout
            $attempts['count'] = 0;
        }
        $_SESSION['login_attempts'] = $attempts;
        return ['success' => false, 'error' => 'Invalid username/email or password.'];
    }

    unset($_SESSION['login_attempts']);
    session_regenerate_id(true);

    $_SESSION['admin_id']       = (int) $admin['id'];
    $_SESSION['admin_name']     = $admin['name'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_email']    = $admin['email'];
    $_SESSION['admin_role']     = $admin['role'];

    $upd = $pdo->prepare('UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = :id');
    $upd->execute([':id' => $admin['id']]);

    return ['success' => true, 'error' => null];
}

function logoutAdmin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
