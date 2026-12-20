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

// Keep a readable project name for the audit notification before cascading deletion.
$project = get_project($pdo, $projectId);
$pdo->prepare('DELETE FROM projects WHERE id = :id')->execute([':id' => $projectId]);
notify_admins($pdo, 'Project deleted', $user['full_name'] . ' deleted the project "' . $project['name'] . '".', 'pages/projects.php', 'projects');

set_flash('success', 'Project deleted.');
redirect('pages/projects.php');
