<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
$pdo  = getDB();
$id   = get_id('id');

$project = $id ? get_project($pdo, $id) : null;
if (!$project || !can_view_project($pdo, $id, $user)) {
    http_response_code(404);
    exit('Project not found.');
}

$canManage = can_manage_project($pdo, $id, $user);
$members   = get_project_members($pdo, $id);
$addable   = $canManage ? get_addable_users($pdo, $id) : [];
$tasks     = get_tasks($pdo, $user, ['project_id' => $id]);
$activity  = ($canManage || $user['role'] === ROLE_ADMIN) ? get_recent_activity($pdo, $user, $id, 10) : [];

$total    = count($tasks);
$done     = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
$progress = $total > 0 ? (int) round($done / $total * 100) : 0;

$pageTitle  = $project['name'];
$activePage = 'projects.php';
$useLayout  = true;
$extraCss   = ['projects.css', 'tasks.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1><?= e($project['name']) ?> <?= badge($project['status']) ?></h1>
        <p class="muted">Manager: <?= e($project['manager_name']) ?> · <?= e(format_date($project['start_date'])) ?> → <?= e(format_date($project['end_date'])) ?></p>
    </div>
    <div class="header-actions">
        <a href="<?= e(url('pages/kanban.php?project_id=' . $id)) ?>" class="btn btn-outline">Kanban Board</a>
        <?php if ($canManage): ?>
            <a href="<?= e(url('pages/task-form.php?project_id=' . $id)) ?>" class="btn btn-primary">+ New Task</a>
            <a href="<?= e(url('pages/project-form.php?id=' . $id)) ?>" class="btn btn-outline">Edit</a>
            <form method="post" action="<?= e(url('actions/projects/delete.php')) ?>" data-confirm="Delete this project and ALL its tasks? This cannot be undone.">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <p><?= nl2br(e((string) $project['description'] ?: 'No description provided.')) ?></p>
    <div class="progress"><div class="progress-fill" data-width="<?= (int) $progress ?>"></div></div>
    <div class="project-meta"><span><?= $progress ?>% complete</span><span><?= $done ?>/<?= $total ?> tasks done</span></div>
</section>

<div class="grid-2 section-gap">
    <section class="card">
        <h2>Team Members (<?= count($members) ?>)</h2>
        <ul class="list">
            <?php foreach ($members as $m): ?>
                <li>
                    <div><strong><?= e($m['full_name']) ?></strong> <?= badge($m['role']) ?><br><small class="muted"><?= e($m['email']) ?></small></div>
                    <?php if ($canManage && (int) $m['id'] !== (int) $project['manager_id']): ?>
                        <form method="post" action="<?= e(url('actions/projects/remove_member.php')) ?>" data-confirm="Remove this member? Their tasks in this project will become unassigned.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="project_id" value="<?= $id ?>"><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    <?php elseif ((int) $m['id'] === (int) $project['manager_id']): ?>
                        <small class="muted">Manager</small>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($canManage): ?>
            <form method="post" action="<?= e(url('actions/projects/add_member.php')) ?>" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $id ?>">
                <select name="user_id" class="form-control" required>
                    <option value="">Add a member…</option>
                    <?php foreach ($addable as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"><?= e($u['full_name']) ?> (<?= e($u['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Add</button>
            </form>
        <?php endif; ?>
    </section>

    <?php if ($canManage || $user['role'] === ROLE_ADMIN): ?>
    <section class="card">
        <h2>Project Activity</h2>
        <?= render_activity($activity) ?>
    </section>
    <?php endif; ?>
</div>

<section class="card section-gap">
    <h2>Tasks (<?= $total ?>)</h2>
    <?php if (!$tasks): ?>
        <p class="muted">No tasks in this project yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Title</th><th>Assigned to</th><th>Priority</th><th>Status</th><th>Due</th></tr></thead>
                <tbody>
                <?php foreach ($tasks as $t): ?>
                    <tr>
                        <td><a href="<?= e(url('pages/task-details.php?id=' . (int) $t['id'])) ?>"><?= e($t['title']) ?></a></td>
                        <td><?= e($t['assignee_name'] ?? 'Unassigned') ?></td>
                        <td><?= badge($t['priority']) ?></td>
                        <td><?= badge($t['status']) ?></td>
                        <td class="<?= $t['is_overdue'] ? 'overdue' : '' ?>"><?= e(format_date($t['due_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
