<?php
require_once __DIR__ . '/../includes/auth.php';

$user     = require_login();
$search   = input_get('q');
$projects = get_projects(getDB(), $user, $search);

$pageTitle = 'Projects';
$useLayout = true;
$extraCss  = ['projects.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Projects</h1>
    <?php if ($user['role'] === ROLE_MANAGER): ?>
        <a href="<?= e(url('pages/project-form.php')) ?>" class="btn btn-primary">+ New Project</a>
    <?php endif; ?>
</div>

<form method="get" class="search-bar">
    <input type="search" name="q" class="form-control" placeholder="Search projects by name..." value="<?= e($search) ?>">
    <button type="submit" class="btn btn-outline">Search</button>
    <?php if ($search !== ''): ?><a href="<?= e(url('pages/projects.php')) ?>" class="btn btn-outline">Clear</a><?php endif; ?>
</form>

<?php if (!$projects): ?>
    <div class="card empty-state"><p>No projects found.</p></div>
<?php else: ?>
<div class="project-grid">
    <?php foreach ($projects as $p): $progress = project_progress($p); ?>
        <article class="card project-card">
            <div class="project-card-head">
                <h3><a href="<?= e(url('pages/project-details.php?id=' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a></h3>
                <?= badge($p['status']) ?>
            </div>
            <p class="muted"><?= e(mb_strimwidth((string) $p['description'], 0, 110, '…')) ?></p>
            <div class="progress"><div class="progress-fill" data-width="<?= (int) $progress ?>"></div></div>
            <div class="project-meta"><span><?= $progress ?>% complete</span><span><?= (int) $p['total_tasks'] ?> tasks</span><span><?= (int) $p['member_count'] ?> members</span></div>
            <div class="project-meta muted"><span>Manager: <?= e($p['manager_name']) ?></span><span>Ends <?= e(format_date($p['end_date'])) ?></span></div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
