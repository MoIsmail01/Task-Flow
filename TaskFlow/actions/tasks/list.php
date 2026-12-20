<?php
/** JSON endpoint used by filters.js and kanban.js */
require_once __DIR__ . '/../../includes/auth.php';

$user = require_login(true);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$tasks = get_tasks(getDB(), $user, [
    'project_id'  => get_id('project_id'),
    'status'      => input_get('status'),
    'priority'    => input_get('priority'),
    'assigned_to' => input_get('assigned_to'),
    'due'         => input_get('due'),
    'q'           => input_get('q'),
]);

$result = array_map(function (array $t) use ($user) {
    $perm = task_permissions($t, $user);
    return [
        'id'             => (int) $t['id'],
        'title'          => $t['title'],
        'project_id'     => (int) $t['project_id'],
        'project_name'   => $t['project_name'],
        'assignee_name'  => $t['assignee_name'],
        'priority'       => $t['priority'],
        'priority_label' => status_label($t['priority']),
        'status'         => $t['status'],
        'status_label'   => status_label($t['status']),
        'due_date'       => $t['due_date'],
        'due_label'      => format_date($t['due_date']),
        'is_overdue'     => (bool) $t['is_overdue'],
        'can_edit'       => $perm['edit'],
        'can_move'       => $perm['move'],
    ];
}, $tasks);

json_response(['success' => true, 'message' => 'OK', 'data' => ['tasks' => $result]]);
