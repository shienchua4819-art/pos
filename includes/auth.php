<?php
/**
 * Authentication & Role-Based Access Control
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

const SESSION_TIMEOUT_SECONDS = 1800; // 30 minutes auto logout (optional rule)

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'],
        'username'  => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role'      => $_SESSION['role'],
    ];
}

function isAdmin(): bool
{
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function isCashier(): bool
{
    return isLoggedIn() && $_SESSION['role'] === 'cashier';
}

/** Redirect to login if not authenticated; checks inactivity timeout. */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . 'login.php');
        exit;
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT_SECONDS) {
        logoutUser('Session expired due to inactivity');
        header('Location: ' . APP_URL . 'login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/** Restrict a page to admin only. Call after requireLogin(). */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        die('Access denied: Admin privileges required.');
    }
}

/** For AJAX endpoints: returns JSON 401/403 instead of redirecting. */
function requireLoginApi(): void
{
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT_SECONDS) {
        logoutUser('Session expired');
        jsonResponse(['success' => false, 'message' => 'Session expired'], 401);
    }
    $_SESSION['last_activity'] = time();
}

function requireAdminApi(): void
{
    requireLoginApi();
    if (!isAdmin()) {
        jsonResponse(['success' => false, 'message' => 'Admin privileges required'], 403);
    }
}

function jsonResponse(array $data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Attempt to log a user in.
 * @return array{success:bool, message:string}
 */
function attemptLogin(string $username, string $password): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        logAudit(null, 'LOGIN_FAILED', "Failed login attempt for username '{$username}'");
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    if ($user['status'] !== 'active') {
        logAudit($user['id'], 'LOGIN_BLOCKED', 'Login blocked - account inactive');
        return ['success' => false, 'message' => 'This account is inactive. Contact an administrator.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['full_name']     = $user['full_name'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['last_activity'] = time();

    logAudit($user['id'], 'LOGIN', 'User logged in');

    return ['success' => true, 'message' => 'Login successful'];
}

function logoutUser(string $reason = 'User logged out'): void
{
    if (isLoggedIn()) {
        logAudit($_SESSION['user_id'], 'LOGOUT', $reason);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Verify a username/password combo belongs to an ACTIVE admin, without
 * changing the current session. Used for "Admin approval required" flows
 * (e.g. cashier removing a cart item).
 */
function verifyAdminCredentials(string $username, string $password): bool
{
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin' LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) {
        return false;
    }
    if ($user['status'] !== 'active') {
        return false;
    }
    return password_verify($password, $user['password']);
}

function logAudit(?int $userId, string $action, string $description = ''): void
{
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, description) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $action, $description]);
    } catch (Throwable $e) {
        // Do not let audit logging break the app
    }
}

/** Simple CSRF token helpers */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    return $token !== null && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
