<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_login();
require_post('pages/tasks.php');
$pdo = getDB();

$taskId = post_id('task_id');
$task   = $taskId ? get_task($pdo, $taskId) : null;
if (!$task || !is_project_member($pdo, (int) $task['project_id'], (int) $user['id'])) {
    http_response_code(403);
    exit('403 Forbidden');
}

$back    = 'pages/task-details.php?id=' . $taskId . '#comments';
$comment = input_post('comment');
if ($comment === '' || mb_strlen($comment) > 1000) {
    set_flash('error', 'Comment must be between 1 and 1000 characters.');
    redirect($back);
}

$pdo->prepare('INSERT INTO task_comments (task_id, user_id, comment) VALUES (:t, :u, :c)')
    ->execute([':t' => $taskId, ':u' => (int) $user['id'], ':c' => $comment]);

log_activity($pdo, (int) $user['id'], (int) $task['project_id'], $taskId, 'Commented on "' . $task['title'] . '"');

// Notify the assignee and the manager (except the author).
$recipients = array_unique(array_filter([(int) $task['assigned_to'], (int) $task['manager_id']]));
foreach ($recipients as $recipientId) {
    if ($recipientId !== (int) $user['id']) {
        create_notification($pdo, $recipientId, 'New comment',
            $user['full_name'] . ' commented on "' . $task['title'] . '".', 'pages/task-details.php?id=' . $taskId, 'comments');
    }
}

set_flash('success', 'Comment added.');
redirect($back);
