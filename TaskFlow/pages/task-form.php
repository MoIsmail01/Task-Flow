<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
$pdo  = getDB();
$id   = get_id('id');
$task = null;

if ($id) {
    $task = get_task($pdo, $id);
    if (!$task || !task_permissions($task, $user)['edit']) {
        http_response_code(403);
        exit('403 Forbidden');
    }
    $projectId = (int) $task['project_id'];
} else {
    $projectId = get_id('project_id');
    if (!$projectId || !can_manage_project($pdo, $projectId, $user)) {
        http_response_code(403);
        exit('403 Forbidden');
    }
}

$project = get_project($pdo, $projectId);
$members = get_project_members($pdo, $projectId);
$old     = pull_old_input();
$v       = fn(string $key, string $default = '') => (string) ($old[$key] ?? ($task[$key] ?? $default));

$pageTitle  = $task ? 'Edit Task' : 'New Task';
$activePage = 'tasks.php';
$useLayout  = true;
$extraCss   = ['projects.css'];
$extraJs    = ['validation.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div><h1><?= e($pageTitle) ?></h1><p class="muted">Project: <?= e($project['name']) ?></p></div>
</div>

<form class="card form-card" method="post" data-validate novalidate
      action="<?= e(url('actions/tasks/' . ($task ? 'update.php' : 'create.php'))) ?>">
    <?= csrf_field() ?>
    <?php if ($task): ?>
        <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
    <?php else: ?>
        <input type="hidden" name="project_id" value="<?= $projectId ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="title">Task title</label>
        <input type="text" id="title" name="title" class="form-control" maxlength="200" required value="<?= e($v('title')) ?>">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control" maxlength="3000" rows="4"><?= e($v('description')) ?></textarea>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="assigned_to">Assigned to</label>
            <select id="assigned_to" name="assigned_to" class="form-control">
                <option value="">Unassigned</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= $v('assigned_to') === (string) $m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="priority">Priority</label>
            <select id="priority" name="priority" class="form-control" required>
                <?php foreach (TASK_PRIORITIES as $p): ?>
                    <option value="<?= e($p) ?>" <?= $v('priority', 'medium') === $p ? 'selected' : '' ?>><?= e(status_label($p)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control" required>
                <?php foreach (TASK_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $v('status', 'todo') === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="start_date">Start date</label>
            <input type="date" id="start_date" name="start_date" class="form-control" value="<?= e($v('start_date')) ?>">
        </div>
        <div class="form-group">
            <label for="due_date">Due date</label>
            <input type="date" id="due_date" name="due_date" class="form-control" data-after="#start_date" value="<?= e($v('due_date')) ?>">
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $task ? 'Save changes' : 'Create task' ?></button>
        <a href="<?= e(url($task ? 'pages/task-details.php?id=' . (int) $task['id'] : 'pages/project-details.php?id=' . $projectId)) ?>" class="btn btn-outline">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
