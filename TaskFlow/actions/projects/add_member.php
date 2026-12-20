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

$stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = :id AND status = 'active' AND role IN ('manager','member')");
$stmt->execute([':id' => $memberId]);
$memberName = $stmt->fetchColumn();

if (!$memberName) {
    set_flash('error', 'Please choose a valid active user.');
    redirect($back);
}

try {
    $pdo->prepare('INSERT INTO project_members (project_id, user_id) VALUES (:p, :u)')
        ->execute([':p' => $projectId, ':u' => $memberId]);
} catch (PDOException $e) {
    set_flash('error', $e->getCode() === '23000' ? 'This user is already a member of the project.' : 'Could not add the member.');
    redirect($back);
}

$project = get_project($pdo, $projectId);
// Let the new member know, and notify the people already working in this project.
create_notification($pdo, $memberId, 'Added to a project',
    'You were added to the project "' . $project['name'] . '".', 'pages/project-details.php?id=' . $projectId, 'members');
$existingStmt = $pdo->prepare('SELECT user_id FROM project_members WHERE project_id = :p AND user_id <> :new_member');
$existingStmt->execute([':p' => $projectId, ':new_member' => $memberId]);
foreach ($existingStmt->fetchAll(PDO::FETCH_COLUMN) as $existingUserId) {
    if ((int) $existingUserId !== (int) $user['id']) {
        create_notification($pdo, (int) $existingUserId, 'New project member',
            $memberName . ' joined the project "' . $project['name'] . '".', 'pages/project-details.php?id=' . $projectId, 'members');
    }
}
log_activity($pdo, (int) $user['id'], $projectId, null, 'Added ' . $memberName . ' to the project');

set_flash('success', $memberName . ' was added to the project.');
redirect($back);
