<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_role([ROLE_MANAGER]);
$pdo  = getDB();
$id   = get_id('id');
$project = null;

if ($id) {
    $project = get_project($pdo, $id);
    if (!$project || !can_manage_project($pdo, $id, $user)) {
        http_response_code(403);
        exit('403 Forbidden');
    }
}

$old = pull_old_input();
$v   = fn(string $key, string $default = '') => (string) ($old[$key] ?? ($project[$key] ?? $default));

$pageTitle  = $project ? 'Edit Project' : 'New Project';
$activePage = 'projects.php';
$useLayout  = true;
$extraCss   = ['projects.css'];
$extraJs    = ['validation.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1><?= e($pageTitle) ?></h1></div>

<form class="card form-card" method="post" data-validate novalidate
      action="<?= e(url('actions/projects/' . ($project ? 'update.php' : 'create.php'))) ?>">
    <?= csrf_field() ?>
    <?php if ($project): ?><input type="hidden" name="id" value="<?= (int) $project['id'] ?>"><?php endif; ?>

    <div class="form-group">
        <label for="name">Project name</label>
        <input type="text" id="name" name="name" class="form-control" maxlength="150" required value="<?= e($v('name')) ?>">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control" maxlength="2000" rows="4"><?= e($v('description')) ?></textarea>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="start_date">Start date</label>
            <input type="date" id="start_date" name="start_date" class="form-control" required value="<?= e($v('start_date')) ?>">
        </div>
        <div class="form-group">
            <label for="end_date">End date</label>
            <input type="date" id="end_date" name="end_date" class="form-control" required data-after="#start_date" value="<?= e($v('end_date')) ?>">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control" required>
                <?php foreach (PROJECT_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $v('status', 'planning') === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $project ? 'Save changes' : 'Create project' ?></button>
        <a href="<?= e(url($project ? 'pages/project-details.php?id=' . (int) $project['id'] : 'pages/projects.php')) ?>" class="btn btn-outline">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
