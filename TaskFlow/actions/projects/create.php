<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
require_post('pages/projects.php');
$pdo = getDB();

[$data, $errors] = validate_project_input();
if ($errors) {
    foreach ($errors as $error) { set_flash('error', $error); }
    set_old_input($data);
    redirect('pages/project-form.php');
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO projects (name, description, manager_id, start_date, end_date, status)
         VALUES (:name, :description, :manager, :start, :end, :status)'
    );
    $stmt->execute([
        ':name' => $data['name'], ':description' => $data['description'] ?: null,
        ':manager' => (int) $user['id'], ':start' => $data['start_date'],
        ':end' => $data['end_date'], ':status' => $data['status'],
    ]);
    $projectId = (int) $pdo->lastInsertId();

    // The manager is automatically a member of his own project.
    $pdo->prepare('INSERT INTO project_members (project_id, user_id) VALUES (:p, :u)')
        ->execute([':p' => $projectId, ':u' => (int) $user['id']]);

    log_activity($pdo, (int) $user['id'], $projectId, null, 'Created project "' . $data['name'] . '"');
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('[TaskFlow] create project: ' . $e->getMessage());
    set_flash('error', 'Could not create the project. Please try again.');
    set_old_input($data);
    redirect('pages/project-form.php');
}

notify_admins($pdo, 'New project created', $user['full_name'] . ' created the project "' . $data['name'] . '".', 'pages/projects.php', 'projects');

set_flash('success', 'Project created successfully.');
redirect('pages/project-details.php?id=' . $projectId);
