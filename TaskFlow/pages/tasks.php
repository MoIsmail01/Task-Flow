<?php
require_once __DIR__ . '/../includes/auth.php';

$user     = require_login();
$pdo      = getDB();
$projects = get_projects($pdo, $user);
$people   = get_filter_users($pdo, $user);

$pageTitle = 'Tasks';
$useLayout = true;
$extraCss  = ['tasks.css'];
$extraJs   = ['filters.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Tasks</h1></div>

<form id="filterForm" class="card filter-bar">
    <input type="search" name="q" class="form-control" placeholder="Search by task title or project name…">
    <select name="project_id" class="form-control">
        <option value="">All projects</option>
        <?php foreach ($projects as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="status" class="form-control">
        <option value="">All statuses</option>
        <?php foreach (TASK_STATUSES as $s): ?><option value="<?= e($s) ?>"><?= e(status_label($s)) ?></option><?php endforeach; ?>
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
    <select name="due" class="form-control">
        <option value="">Any due date</option>
        <option value="overdue">Overdue</option>
        <option value="today">Due today</option>
        <option value="week">Due in 7 days</option>
        <option value="none">No due date</option>
    </select>
    <button type="button" id="clearFilters" class="btn btn-outline">Clear Filters</button>
</form>

<section class="card">
    <p class="muted" id="resultCount">Loading tasks…</p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Title</th><th>Project</th><th>Assigned to</th><th>Priority</th><th>Status</th><th>Due</th></tr></thead>
            <tbody id="tasksBody"></tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
