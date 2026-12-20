<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_login();
require_post('pages/tasks.php');
$pdo = getDB();

$commentId = post_id('comment_id');
$stmt = $pdo->prepare('SELECT c.id, c.user_id, c.task_id, t.project_id FROM task_comments c JOIN tasks t ON t.id = c.task_id WHERE c.id = :id');
$stmt->execute([':id' => $commentId]);
$comment = $stmt->fetch();

// Allowed: the author, or the manager who owns the project.
if (!$comment || ((int) $comment['user_id'] !== (int) $user['id']
        && !can_manage_project($pdo, (int) $comment['project_id'], $user))) {
    http_response_code(403);
    exit('403 Forbidden');
}

$pdo->prepare('DELETE FROM task_comments WHERE id = :id')->execute([':id' => $commentId]);
set_flash('success', 'Comment deleted.');
redirect('pages/task-details.php?id=' . (int) $comment['task_id'] . '#comments');
