<?php
require_once __DIR__ . '/../../includes/auth.php';

$ajax = is_ajax_request();
$user = require_login($ajax);

/** Answer with JSON (AJAX) or flash + redirect (normal form). */
function reply(bool $ok, string $message, int $code, int $taskId, array $data = [])
{
    if (is_ajax_request()) {
        json_response(['success' => $ok, 'message' => $message, 'data' => $data], $code);
    }
    set_flash($ok ? 'success' : 'error', $message);
    redirect($taskId ? 'pages/task-details.php?id=' . $taskId : 'pages/tasks.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(false, 'Method not allowed.', 405, 0);
}
csrf_require('pages/tasks.php');

$pdo    = getDB();
$taskId = post_id('task_id');
$status = input_post('status');
$task   = $taskId ? get_task($pdo, $taskId) : null;

if (!$task || !can_view_project($pdo, (int) $task['project_id'], $user)) {
    reply(false, 'Task not found.', 404, 0);
}
if (!is_allowed_value($status, TASK_STATUSES)) {
    reply(false, 'Invalid status.', 422, $taskId);
}
if (!task_permissions($task, $user)['move']) {
    reply(false, 'You are not allowed to change the status of this task.', 403, $taskId);
}

if ($task['status'] !== $status) {
    $pdo->prepare('UPDATE tasks SET status = :s WHERE id = :id')->execute([':s' => $status, ':id' => $taskId]);

    log_activity($pdo, (int) $user['id'], (int) $task['project_id'], $taskId,
        'Moved "' . $task['title'] . '" from ' . status_label($task['status']) . ' to ' . status_label($status));

    // Tell the project manager when a task is completed by someone else.
    if ($status === 'done' && (int) $task['manager_id'] !== (int) $user['id']) {
        create_notification($pdo, (int) $task['manager_id'], 'Task completed',
            $user['full_name'] . ' completed "' . $task['title'] . '".', 'pages/task-details.php?id=' . $taskId, 'tasks');
    }
}

reply(true, 'Task moved to ' . status_label($status) . '.', 200, $taskId, ['status' => $status]);
