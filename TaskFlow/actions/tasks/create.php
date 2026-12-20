<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
require_post('pages/projects.php');
$pdo = getDB();

$projectId = post_id('project_id');
if (!$projectId || !can_manage_project($pdo, $projectId, $user)) {
    http_response_code(403);
    exit('403 Forbidden');
}

[$data, $errors] = validate_task_input($pdo, $projectId);
if ($errors) {
    foreach ($errors as $error) { set_flash('error', $error); }
    set_old_input($data);
    redirect('pages/task-form.php?project_id=' . $projectId);
}

$stmt = $pdo->prepare(
    'INSERT INTO tasks (project_id, title, description, assigned_to, created_by, priority, status, start_date, due_date)
     VALUES (:project, :title, :description, :assigned, :creator, :priority, :status, :start, :due)'
);
$stmt->execute([
    ':project' => $projectId, ':title' => $data['title'], ':description' => $data['description'] ?: null,
    ':assigned' => $data['assigned_to'], ':creator' => (int) $user['id'],
    ':priority' => $data['priority'], ':status' => $data['status'],
    ':start' => $data['start_date'], ':due' => $data['due_date'],
]);
$taskId = (int) $pdo->lastInsertId();

log_activity($pdo, (int) $user['id'], $projectId, $taskId, 'Created task "' . $data['title'] . '"');

if ($data['assigned_to'] !== null) {
    log_activity($pdo, (int) $user['id'], $projectId, $taskId,
        'Assigned task "' . $data['title'] . '" to ' . get_user_name($pdo, $data['assigned_to']));
    if ($data['assigned_to'] !== (int) $user['id']) {
        create_notification($pdo, $data['assigned_to'], 'New task assigned',
            'You were assigned the task "' . $data['title'] . '".', 'pages/task-details.php?id=' . $taskId, 'tasks');
    }
}

set_flash('success', 'Task created successfully.');
redirect('pages/task-details.php?id=' . $taskId, 'tasks');
