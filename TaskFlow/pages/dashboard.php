<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
$pdo  = getDB();

$projects       = get_projects($pdo, $user);
$stats          = get_dashboard_stats($pdo, $user);
$activeProjects = count(array_filter($projects, fn($p) => $p['status'] === 'active'));
$upcoming       = get_dashboard_tasks($pdo, $user, 'upcoming', 5);
$recentTasks    = get_dashboard_tasks($pdo, $user, 'recent', 5);
$activity       = $user['role'] === ROLE_MEMBER ? [] : get_recent_activity($pdo, $user, null, 8);
$userStats      = $user['role'] === ROLE_ADMIN ? get_user_stats($pdo) : null;

$cards = [
    ['Total Projects',  count($projects),   'card-blue'],
    ['Active Projects', $activeProjects,    'card-green'],
    ['Total Tasks',     $stats['total'],    'card-blue'],
    ['Completed Tasks', $stats['done'],     'card-green'],
    ['Pending Tasks',   $stats['pending'],  'card-yellow'],
    ['Overdue Tasks',   $stats['overdue'],  'card-red'],
];
$distTotal = max(1, $stats['total']);

$pageTitle = 'Dashboard';
$useLayout = true;
$extraCss  = ['projects.css', 'tasks.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Welcome, <?= e($user['full_name']) ?></h1>
        <p class="muted">
            <?= $user['role'] === ROLE_ADMIN ? 'System overview' : ($user['role'] === ROLE_MANAGER ? 'Overview of your projects' : 'Overview of your assigned tasks') ?>
        </p>
    </div>
    <?php if ($user['role'] === ROLE_MANAGER): ?>
        <a href="<?= e(url('pages/project-form.php')) ?>" class="btn btn-primary">+ New Project</a>
    <?php endif; ?>
</div>

<section class="stats-grid">
    <?php foreach ($cards as [$label, $value, $class]): ?>
        <div class="stat-card <?= $class ?>"><span class="stat-value"><?= (int) $value ?></span><span class="stat-label"><?= e($label) ?></span></div>
    <?php endforeach; ?>
</section>

<?php if ($userStats): ?>
<section class="stats-grid">
    <div class="stat-card card-blue"><span class="stat-value"><?= $userStats['total'] ?></span><span class="stat-label">Registered Users</span></div>
    <div class="stat-card card-green"><span class="stat-value"><?= $userStats['active'] ?></span><span class="stat-label">Active Users</span></div>
    <div class="stat-card card-red"><span class="stat-value"><?= $userStats['inactive'] ?></span><span class="stat-label">Inactive Users</span></div>
</section>
<?php endif; ?>

<div class="grid-2">
    <section class="card">
        <h2>Task Distribution</h2>
        <?php foreach (['todo' => 'To Do', 'doing' => 'Doing', 'done' => 'Done'] as $key => $label): ?>
            <div class="dist-row">
                <span><?= e($label) ?></span>
                <div class="bar"><div class="bar-fill bar-<?= $key ?>" data-width="<?= (int) round($stats[$key] / $distTotal * 100) ?>"></div></div>
                <strong><?= $stats[$key] ?></strong>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <h2>Recent Projects</h2>
        <?php if (!$projects): ?>
            <p class="muted">No projects yet.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach (array_slice($projects, 0, 4) as $p): ?>
                    <li>
                        <a href="<?= e(url('pages/project-details.php?id=' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a>
                        <?= badge($p['status']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Upcoming Deadlines</h2>
        <?php if (!$upcoming): ?>
            <p class="muted">No upcoming deadlines.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($upcoming as $t): ?>
                    <li>
                        <div><a href="<?= e(url('pages/task-details.php?id=' . (int) $t['id'])) ?>"><?= e($t['title']) ?></a>
                            <small class="muted"> · <?= e($t['project_name']) ?></small></div>
                        <span><?= badge($t['priority']) ?> <small><?= e(format_date($t['due_date'])) ?></small></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2><?= $user['role'] === ROLE_MEMBER ? 'Recently Assigned Tasks' : 'Recent Tasks' ?></h2>
        <?php if (!$recentTasks): ?>
            <p class="muted">No tasks yet.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($recentTasks as $t): ?>
                    <li>
                        <div><a href="<?= e(url('pages/task-details.php?id=' . (int) $t['id'])) ?>"><?= e($t['title']) ?></a>
                            <small class="muted"> · <?= e($t['assignee_name'] ?? 'Unassigned') ?></small></div>
                        <?= badge($t['status']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php if ($user['role'] !== ROLE_MEMBER): ?>
<section class="card section-gap">
    <h2>Recent Activity</h2>
    <?= render_activity($activity) ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
