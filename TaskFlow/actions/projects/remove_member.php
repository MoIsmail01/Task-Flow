<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
require_post('pages/projects.php');
$pdo = getDB();

$projectId = post_id('project_id');
$memberId  = post_id('user_id');
$back      = 'pages/project-details.php?id=' . $projectId;

if (!$projectId || !can_manage_project($pdo, $projectId, $user)) {
    http_response_code(403);
    exit('403 Forbidden');
}

$project = get_project($pdo, $projectId);
if ((int) $project['manager_id'] === $memberId) {
    set_flash('error', 'The project manager cannot be removed.');
    redirect($back);
}

$pdo->beginTransaction();
// Tasks of the removed member become unassigned.
$pdo->prepare('UPDATE tasks SET assigned_to = NULL WHERE project_id = :p AND assigned_to = :u')
    ->execute([':p' => $projectId, ':u' => $memberId]);
$deleted = $pdo->prepare('DELETE FROM project_members WHERE project_id = :p AND user_id = :u');
$deleted->execute([':p' => $projectId, ':u' => $memberId]);
$pdo->commit();

if ($deleted->rowCount() > 0) {
    create_notification($pdo, $memberId, 'Removed from a project',
        'You were removed from the project "' . $project['name'] . '".', null, 'members');
    log_activity($pdo, (int) $user['id'], $projectId, null, 'Removed ' . get_user_name($pdo, $memberId) . ' from the project');
    set_flash('success', 'Member removed. Their tasks are now unassigned.');
} else {
    set_flash('error', 'This user is not a member of the project.');
}
redirect($back);
