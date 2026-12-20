<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
require_post('pages/tasks.php');
$pdo = getDB();

$taskId = post_id('task_id');
$task   = $taskId ? get_task($pdo, $taskId) : null;
if (!$task || !task_permissions($task, $user)['edit']) {
    http_response_code(403);
    exit('403 Forbidden');
}

$pdo->prepare('DELETE FROM tasks WHERE id = :id')->execute([':id' => $taskId]);
log_activity($pdo, (int) $user['id'], (int) $task['project_id'], null, 'Deleted task "' . $task['title'] . '"');

set_flash('success', 'Task deleted.');
redirect('pages/project-details.php?id=' . (int) $task['project_id']);
