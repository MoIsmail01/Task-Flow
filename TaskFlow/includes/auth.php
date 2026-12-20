<!-- Mohamed Ismail -->
<?php
/**
 * includes/auth.php
 * Bootstrap + authentication + authorization.
 * Every page and action starts with:  require_once '.../includes/auth.php';
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/queries.php';

/* ---------------------------------------------------------------
 * Session
 * ------------------------------------------------------------- */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');   // reject unknown session IDs
    ini_set('session.use_only_cookies', '1');  // never accept IDs from the URL

    session_name('taskflow_session');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie dies when the browser closes
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,       // JavaScript cannot read the cookie
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout: forget the user after SESSION_LIFETIME seconds of inactivity.
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_unset();
        session_regenerate_id(true);
        set_flash('warning', 'Your session expired. Please log in again.');
    }
    $_SESSION['last_activity'] = time();
}

/* ---------------------------------------------------------------
 * Current user
 * ------------------------------------------------------------- */

/**
 * Return the logged-in user (id, full_name, email, role) or null.
 * The data is read from the database on each request, so a deactivated
 * account or a changed role takes effect immediately.
 */
function current_user(): ?array
{
    static $user = false;     // false = not loaded yet

    if ($user !== false) {
        return $user;
    }

    if (empty($_SESSION['user_id'])) {
        $rememberedId = restore_remembered_login();
        if ($rememberedId) {
            $_SESSION['user_id'] = $rememberedId;
            $_SESSION['last_activity'] = time();
        } else {
            return $user = null;
        }
    }

    $stmt = getDB()->prepare(
        'SELECT id, full_name, email, role, status FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => (int) $_SESSION['user_id']]);
    $found = $stmt->fetch();

    if (!$found || $found['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return $user = null;
    }

    return $user = $found;
}

/** Log a user in: regenerate the session ID to prevent session fixation. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf_token']);       // fresh CSRF token for the new session
}

/** Destroy the session completely. */
function logout_user(): void
{
    revoke_current_remember_token();
    clear_remember_cookie();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

/* ---------------------------------------------------------------
 * Remember-me persistent login
 * Requires database/2026_auth_features.sql to be imported once.
 * ------------------------------------------------------------- */

function remember_cookie_options(int $expires): array
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    return ['expires' => $expires, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'];
}

function clear_remember_cookie(): void
{
    setcookie('taskflow_remember', '', remember_cookie_options(time() - 3600));
    unset($_COOKIE['taskflow_remember']);
}

function create_remember_token(int $userId): void
{
    $selector = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + (30 * 86400);
    $stmt = getDB()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (:u,:s,:h,FROM_UNIXTIME(:e))');
    $stmt->execute([':u'=>$userId, ':s'=>$selector, ':h'=>hash('sha256',$validator), ':e'=>$expires]);
    setcookie('taskflow_remember', $selector . ':' . $validator, remember_cookie_options($expires));
}

function restore_remembered_login(): ?int
{
    $raw = $_COOKIE['taskflow_remember'] ?? '';
    if (!is_string($raw) || substr_count($raw, ':') !== 1) return null;
    [$selector, $validator] = explode(':', $raw, 2);
    if (!preg_match('/^[a-f0-9]{18}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
        clear_remember_cookie(); return null;
    }
    $stmt = getDB()->prepare('SELECT id, user_id, token_hash FROM remember_tokens WHERE selector=:s AND expires_at > NOW() LIMIT 1');
    $stmt->execute([':s'=>$selector]);
    $row = $stmt->fetch();
    if (!$row || !hash_equals($row['token_hash'], hash('sha256',$validator))) {
        if ($row) { $del=getDB()->prepare('DELETE FROM remember_tokens WHERE id=:id'); $del->execute([':id'=>$row['id']]); }
        clear_remember_cookie(); return null;
    }
    // Rotate the token on every successful restoration.
    $del=getDB()->prepare('DELETE FROM remember_tokens WHERE id=:id'); $del->execute([':id'=>$row['id']]);
    create_remember_token((int)$row['user_id']);
    return (int)$row['user_id'];
}

function revoke_current_remember_token(): void
{
    $raw = $_COOKIE['taskflow_remember'] ?? '';
    if (is_string($raw) && strpos($raw, ':') !== false) {
        [$selector] = explode(':', $raw, 2);
        if (preg_match('/^[a-f0-9]{18}$/', $selector)) {
            $stmt=getDB()->prepare('DELETE FROM remember_tokens WHERE selector=:s');
            $stmt->execute([':s'=>$selector]);
        }
    }
}

/* ---------------------------------------------------------------
 * Route protection (role level)
 * ------------------------------------------------------------- */

/**
 * Make sure someone is logged in.
 * @param bool $json true for AJAX endpoints (answers with JSON 401 instead of redirecting)
 */
function require_login(bool $json = false): array
{
    $user = current_user();

    if ($user === null) {
        if ($json) {
            json_response(['success' => false, 'message' => 'Authentication required.'], 401);
        }
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }

    return $user;
}

/** Make sure the logged-in user has one of the given roles. */
function require_role(array $roles, bool $json = false): array
{
    $user = require_login($json);

    if (!in_array($user['role'], $roles, true)) {
        if ($json) {
            json_response(['success' => false, 'message' => 'You do not have permission to do this.'], 403);
        }
        http_response_code(403);
        exit('403 Forbidden - You do not have permission to access this page.');
    }

    return $user;
}

/* ---------------------------------------------------------------
 * Authorization (project level) - used by Modules 2, 3, 4, 5
 * ------------------------------------------------------------- */

/** Is this user a member of the project? (the manager is also a member) */
function is_project_member(PDO $pdo, int $projectId, int $userId): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM project_members WHERE project_id = :p AND user_id = :u LIMIT 1'
    );
    $stmt->execute([':p' => $projectId, ':u' => $userId]);
    return (bool) $stmt->fetchColumn();
}

/** Admin sees every project; others only projects they belong to. */
function can_view_project(PDO $pdo, int $projectId, array $user): bool
{
    return $user['role'] === ROLE_ADMIN
        || is_project_member($pdo, $projectId, (int) $user['id']);
}

/** Only the manager who owns the project may change it. */
function can_manage_project(PDO $pdo, int $projectId, array $user): bool
{
    if ($user['role'] !== ROLE_MANAGER) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT 1 FROM projects WHERE id = :id AND manager_id = :m LIMIT 1');
    $stmt->execute([':id' => $projectId, ':m' => (int) $user['id']]);
    return (bool) $stmt->fetchColumn();
}

// Start the session as soon as this file is included.
start_secure_session();
