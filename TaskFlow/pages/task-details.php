<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
$pdo  = getDB();
$id   = get_id('id');
$task = $id ? get_task($pdo, $id) : null;

if (!$task || !can_view_project($pdo, (int) $task['project_id'], $user)) {
    http_response_code(404);
    exit('Task not found.');
}

$perm       = task_permissions($task, $user);
$comments   = get_task_comments($pdo, $id);
$canComment = is_project_member($pdo, (int) $task['project_id'], (int) $user['id']);
$isOverdue  = $task['status'] !== 'done' && $task['due_date'] && $task['due_date'] < date('Y-m-d');

$pageTitle  = $task['title'];
$activePage = 'tasks.php';
$useLayout  = true;
$extraCss   = ['projects.css', 'tasks.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1><?= e($task['title']) ?></h1>
        <p class="muted">in <a href="<?= e(url('pages/project-details.php?id=' . (int) $task['project_id'])) ?>"><?= e($task['project_name']) ?></a></p>
    </div>
    <?php if ($perm['edit']): ?>
    <div class="header-actions">
        <a href="<?= e(url('pages/task-form.php?id=' . $id)) ?>" class="btn btn-outline">Edit</a>
        <form method="post" action="<?= e(url('actions/tasks/delete.php')) ?>" data-confirm="Delete this task permanently?">
            <?= csrf_field() ?><input type="hidden" name="task_id" value="<?= $id ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Details</h2>
        <dl class="details">
            <dt>Status</dt><dd><?= badge($task['status']) ?></dd>
            <dt>Priority</dt><dd><?= badge($task['priority']) ?></dd>
            <dt>Assigned to</dt><dd><?= e($task['assignee_name'] ?? 'Unassigned') ?></dd>
            <dt>Created by</dt><dd><?= e($task['creator_name']) ?></dd>
            <dt>Start date</dt><dd><?= e(format_date($task['start_date'])) ?></dd>
            <dt>Due date</dt><dd class="<?= $isOverdue ? 'overdue' : '' ?>"><?= e(format_date($task['due_date'])) ?><?= $isOverdue ? ' (overdue)' : '' ?></dd>
            <dt>Created</dt><dd><?= e(format_datetime($task['created_at'])) ?></dd>
            <dt>Last updated</dt><dd><?= e(format_datetime($task['updated_at'])) ?></dd>
        </dl>

        <?php if ($perm['move']): ?>
            <form method="post" action="<?= e(url('actions/tasks/update_status.php')) ?>" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="task_id" value="<?= $id ?>">
                <select name="status" class="form-control">
                    <?php foreach (TASK_STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= $task['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Update status</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Description</h2>
        <p><?= nl2br(e((string) $task['description'] ?: 'No description provided.')) ?></p>
    </section>
</div>

<section class="card section-gap" id="comments">
    <h2>Comments (<?= count($comments) ?>)</h2>
    <?php if (!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?>
    <?php foreach ($comments as $c): ?>
        <article class="comment">
            <div class="comment-head">
                <strong><?= e($c['full_name']) ?></strong>
                <small class="muted"><?= e(format_datetime($c['created_at'])) ?></small>
                <?php if ((int) $c['user_id'] === (int) $user['id'] || $perm['edit']): ?>
                    <form method="post" action="<?= e(url('actions/comments/delete.php')) ?>" data-confirm="Delete this comment?">
                        <?= csrf_field() ?><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="link-btn">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
            <p><?= nl2br(e($c['comment'])) ?></p>
        </article>
    <?php endforeach; ?>

    <?php if ($canComment): ?>
        <form method="post" action="<?= e(url('actions/comments/add.php')) ?>" data-validate novalidate class="comment-form">
            <?= csrf_field() ?><input type="hidden" name="task_id" value="<?= $id ?>">
            <div class="form-group">
                <textarea name="comment" class="form-control" rows="3" maxlength="1000" placeholder="Write a comment..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Add comment</button>
        </form>
    <?php endif; ?>
</section>
<?php $extraJs = ['validation.js']; require __DIR__ . '/../includes/footer.php'; ?>
