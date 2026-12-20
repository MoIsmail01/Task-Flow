<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
require_post('pages/projects.php');
$pdo = getDB();

$projectId = post_id('id');
if (!$projectId || !can_manage_project($pdo, $projectId, $user)) {
    http_response_code(403);
    exit('403 Forbidden');
}

[$data, $errors] = validate_project_input();
if ($errors) {
    foreach ($errors as $error) { set_flash('error', $error); }
    set_old_input($data);
    redirect('pages/project-form.php?id=' . $projectId);
}

$stmt = $pdo->prepare(
    'UPDATE projects SET name = :name, description = :description, start_date = :start,
            end_date = :end, status = :status WHERE id = :id'
);
$stmt->execute([
    ':name' => $data['name'], ':description' => $data['description'] ?: null,
    ':start' => $data['start_date'], ':end' => $data['end_date'],
    ':status' => $data['status'], ':id' => $projectId,
]);

log_activity($pdo, (int) $user['id'], $projectId, null, 'Updated project "' . $data['name'] . '"');
notify_admins($pdo, 'Project updated', $user['full_name'] . ' updated the project "' . $data['name'] . '".', 'pages/projects.php', 'projects');
set_flash('success', 'Project updated successfully.');
redirect('pages/project-details.php?id=' . $projectId);
