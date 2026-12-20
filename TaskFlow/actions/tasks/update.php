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
$projectId = (int) $task['project_id'];

[$data, $errors] = validate_task_input($pdo, $projectId);
if ($errors) {
    foreach ($errors as $error) { set_flash('error', $error); }
    set_old_input($data);
    redirect('pages/task-form.php?id=' . $taskId);
}

$stmt = $pdo->prepare(
    'UPDATE tasks SET title = :title, description = :description, assigned_to = :assigned,
            priority = :priority, status = :status, start_date = :start, due_date = :due
     WHERE id = :id'
);
$stmt->execute([
    ':title' => $data['title'], ':description' => $data['description'] ?: null,
    ':assigned' => $data['assigned_to'], ':priority' => $data['priority'], ':status' => $data['status'],
    ':start' => $data['start_date'], ':due' => $data['due_date'], ':id' => $taskId,
]);

log_activity($pdo, (int) $user['id'], $projectId, $taskId, 'Updated task "' . $data['title'] . '"');

$oldAssignee = $task['assigned_to'] !== null ? (int) $task['assigned_to'] : null;
if ($data['assigned_to'] !== $oldAssignee && $data['assigned_to'] !== null) {
    log_activity($pdo, (int) $user['id'], $projectId, $taskId,
        'Assigned task "' . $data['title'] . '" to ' . get_user_name($pdo, $data['assigned_to']));
    if ($data['assigned_to'] !== (int) $user['id']) {
        create_notification($pdo, $data['assigned_to'], 'New task assigned',
            'You were assigned the task "' . $data['title'] . '".', 'pages/task-details.php?id=' . $taskId, 'tasks');
    }
}
if ($data['status'] !== $task['status']) {
    log_activity($pdo, (int) $user['id'], $projectId, $taskId,
        'Changed status of "' . $data['title'] . '" from ' . status_label($task['status']) . ' to ' . status_label($data['status']));
}

set_flash('success', 'Task updated successfully.');
redirect('pages/task-details.php?id=' . $taskId, 'tasks');
