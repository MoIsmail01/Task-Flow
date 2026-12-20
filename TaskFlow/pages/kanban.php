<?php
require_once __DIR__ . '/../includes/auth.php';

$user     = require_login();
$pdo      = getDB();
$projects = get_projects($pdo, $user);
$people   = get_filter_users($pdo, $user);
$selected = get_id('project_id');

$pageTitle = 'Kanban Board';
$useLayout = true;
$extraCss  = ['tasks.css'];
$extraJs   = ['kanban.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Kanban Board</h1></div>

<form id="kanbanFilters" class="card filter-bar">
    <input type="search" name="q" class="form-control" placeholder="Search tasks…">
    <select name="project_id" class="form-control">
        <option value="">All projects</option>
        <?php foreach ($projects as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $selected === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="priority" class="form-control">
        <option value="">All priorities</option>
        <?php foreach (TASK_PRIORITIES as $p): ?><option value="<?= e($p) ?>"><?= e(status_label($p)) ?></option><?php endforeach; ?>
    </select>
    <select name="assigned_to" class="form-control">
        <option value="">Any member</option>
        <option value="unassigned">Unassigned</option>
        <?php foreach ($people as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?>
    </select>
    <button type="button" id="clearFilters" class="btn btn-outline">Clear Filters</button>
</form>

<p class="muted">Drag a card to another column to change its status. On touch screens use the dropdown on the card.</p>

<div class="kanban-board" id="kanbanBoard">
    <?php foreach (['todo' => 'To Do', 'doing' => 'Doing', 'done' => 'Done'] as $key => $label): ?>
        <section class="kanban-column">
            <header class="kanban-column-head kanban-head-<?= $key ?>">
                <h2><?= e($label) ?></h2><span class="badge-count" data-count="<?= $key ?>">0</span>
            </header>
            <div class="kanban-list" data-status="<?= $key ?>"></div>
        </section>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
