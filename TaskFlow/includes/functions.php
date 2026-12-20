<?php
/**
 * includes/functions.php
 * Reusable helper functions used by every module.
 * (Session must already be started - includes/auth.php does that.)
 */

/* ---------------------------------------------------------------
 * Output & navigation
 * ------------------------------------------------------------- */

/** Escape a value for safe HTML output (prevents XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build an absolute URL path inside the app: url('pages/dashboard.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Redirect to a path inside the app and stop the script. */
function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

/** True when the request was sent by fetch()/AJAX from our JavaScript. */
function is_ajax_request(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

/** Send a JSON response and stop. Format: {success, message, data}. */
function json_response(array $payload, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------------------------------------------------------------
 * Flash messages (one-time messages shown after a redirect)
 * ------------------------------------------------------------- */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return all flash messages and clear them. */
function get_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Build the HTML for all pending flash messages. */
function render_flash(): string
{
    $allowed = ['success', 'error', 'warning', 'info'];
    $html = '';

    foreach (get_flash() as $flash) {
        $type = in_array($flash['type'], $allowed, true) ? $flash['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . '" role="alert">'
              .  '<span>' . e($flash['message']) . '</span>'
              .  '<button type="button" class="alert-close" aria-label="Close">&times;</button>'
              .  '</div>';
    }

    return $html;
}

/* ---------------------------------------------------------------
 * Old form input (re-fill the form after a validation error)
 * ------------------------------------------------------------- */

function set_old_input(array $data): void
{
    $_SESSION['old_input'] = $data;
}

/** Return the saved input once, then forget it. */
function pull_old_input(): array
{
    $old = $_SESSION['old_input'] ?? [];
    unset($_SESSION['old_input']);
    return $old;
}

/* ---------------------------------------------------------------
 * Input cleaning & validation
 * ------------------------------------------------------------- */

/** Trim and remove invisible control characters. */
function clean_input(string $value): string
{
    $value = trim($value);
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
}

/** Read a POST field as a cleaned string ('' if missing or not a string). */
function input_post(string $key): string
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? clean_input($_POST[$key]) : '';
}

/** Read a GET field as a cleaned string. */
function input_get(string $key): string
{
    return (isset($_GET[$key]) && is_string($_GET[$key])) ? clean_input($_GET[$key]) : '';
}

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Validate a YYYY-MM-DD date (rejects things like 2025-02-31). */
function is_valid_date(string $date): bool
{
    $parts = explode('-', $date);
    return count($parts) === 3
        && ctype_digit(implode('', $parts))
        && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

/** Check a value against a list of allowed values (enum validation). */
function is_allowed_value(string $value, array $allowed): bool
{
    return in_array($value, $allowed, true);
}

/* ---------------------------------------------------------------
 * Activity log & notifications (used by Modules 2, 3, 4, 5)
 * ------------------------------------------------------------- */

/** Record an important action, e.g. "Created task 'Design logo'". */
function log_activity(PDO $pdo, ?int $userId, ?int $projectId, ?int $taskId, string $action): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, project_id, task_id, action)
         VALUES (:user_id, :project_id, :task_id, :action)'
    );
    $stmt->execute([
        ':user_id'    => $userId,
        ':project_id' => $projectId,
        ':task_id'    => $taskId,
        ':action'     => mb_substr($action, 0, 255),
    ]);
}

/** Create an in-app notification for one user. Categories power the inbox filters. */
function create_notification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null, string $category = 'system'): void
{
    $allowedCategories = ['comments', 'tasks', 'projects', 'members', 'system'];
    if (!in_array($category, $allowedCategories, true)) {
        $category = 'system';
    }
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, link, category)
         VALUES (:user_id, :title, :message, :link, :category)'
    );
    $stmt->execute([
        ':user_id'  => $userId,
        ':title'    => mb_substr($title, 0, 150),
        ':message'  => mb_substr($message, 0, 500),
        ':link'     => $link,
        ':category' => $category,
    ]);
}

/** Notify every active administrator about an important system-level event. */
function notify_admins(PDO $pdo, string $title, string $message, ?string $link = null, string $category = 'system'): void
{
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
        create_notification($pdo, (int) $adminId, $title, $message, $link, $category);
    }
}

/* ---------------------------------------------------------------
 * Shared helpers added for the complete TaskFlow application
 * ------------------------------------------------------------- */
function require_post(string $redirectTo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($redirectTo);
    }
    csrf_require($redirectTo);
}

function post_id(string $key): int
{
    return (isset($_POST[$key]) && is_string($_POST[$key]) && ctype_digit($_POST[$key])) ? (int) $_POST[$key] : 0;
}

function get_id(string $key): int
{
    return (isset($_GET[$key]) && is_string($_GET[$key]) && ctype_digit($_GET[$key])) ? (int) $_GET[$key] : 0;
}

function format_date(?string $date): string
{
    return $date ? date('d M Y', strtotime($date)) : '—';
}

function format_datetime(string $dateTime): string
{
    return date('d M Y, H:i', strtotime($dateTime));
}

function status_label(string $value): string
{
    $labels = [
        'todo' => 'To Do', 'doing' => 'Doing', 'done' => 'Done',
        'planning' => 'Planning', 'active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed',
    ];
    return $labels[$value] ?? ucfirst($value);
}

function badge(string $value, ?string $label = null): string
{
    return '<span class="badge badge-' . e($value) . '">' . e($label ?? status_label($value)) . '</span>';
}

function render_activity(array $items): string
{
    if (!$items) return '<p class="muted">No activity yet.</p>';
    $html = '<ul class="list">';
    foreach ($items as $item) {
        $html .= '<li><div><strong>' . e($item['full_name'] ?? 'Unknown user') . '</strong> ' . e($item['action'])
              . (!empty($item['project_name']) ? ' <span class="muted">· ' . e($item['project_name']) . '</span>' : '')
              . '</div><small class="muted">' . e(format_datetime($item['created_at'])) . '</small></li>';
    }
    return $html . '</ul>';
}
