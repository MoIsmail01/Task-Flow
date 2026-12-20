<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
$pdo  = getDB();
generate_deadline_notifications($pdo, (int) $user['id']);

$categories = [
    'all'      => 'All',
    'comments' => 'Comments',
    'tasks'    => 'Tasks',
    'projects' => 'Projects',
    'members'  => 'Members',
    'system'   => 'System',
];
$activeCategory = (string) ($_GET['category'] ?? 'all');
if (!array_key_exists($activeCategory, $categories)) $activeCategory = 'all';

$countStmt = $pdo->prepare('SELECT category, COUNT(*) AS total, SUM(is_read = 0) AS unread FROM notifications WHERE user_id = :u GROUP BY category');
$countStmt->execute([':u' => (int) $user['id']]);
$categoryCounts = ['all' => ['total' => 0, 'unread' => 0]];
foreach ($categories as $key => $_label) {
    if ($key !== 'all') $categoryCounts[$key] = ['total' => 0, 'unread' => 0];
}
foreach ($countStmt->fetchAll() as $row) {
    $key = $row['category'];
    if (isset($categoryCounts[$key])) {
        $categoryCounts[$key] = ['total' => (int) $row['total'], 'unread' => (int) $row['unread']];
        $categoryCounts['all']['total'] += (int) $row['total'];
        $categoryCounts['all']['unread'] += (int) $row['unread'];
    }
}

$sql = 'SELECT id, title, message, link, category, is_read, created_at FROM notifications WHERE user_id = :u';
$params = [':u' => (int) $user['id']];
if ($activeCategory !== 'all') {
    $sql .= ' AND category = :category';
    $params[':category'] = $activeCategory;
}
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();
$hasUnread = (bool) array_filter($notifications, fn($n) => !(int) $n['is_read']);

$categoryIcons = ['comments' => '◌', 'tasks' => '✓', 'projects' => '▦', 'members' => '♙', 'system' => '⚙'];
$pageTitle = 'Notifications';
$useLayout = true;
$extraCss  = ['tasks.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header notifications-page-header">
    <div>
        <h1>Notifications</h1>
        <p class="muted">Stay up to date with your work and workspace activity.</p>
    </div>
    <?php if ($hasUnread): ?>
    <form method="post" action="<?= e(url('actions/notifications/mark_read.php')) ?>" class="js-mark-read-form" data-all="1">
        <?= csrf_field() ?><input type="hidden" name="all" value="1">
        <?php if ($activeCategory !== 'all'): ?><input type="hidden" name="category" value="<?= e($activeCategory) ?>"><?php endif; ?>
        <button type="submit" class="btn btn-outline">Mark all as read</button>
    </form>
    <?php endif; ?>
</div>

<nav class="notification-filters" aria-label="Filter notifications">
    <?php foreach ($categories as $key => $label): ?>
        <a class="notification-filter <?= $activeCategory === $key ? 'active' : '' ?>" href="<?= e(url('pages/notifications.php' . ($key === 'all' ? '' : '?category=' . $key))) ?>">
            <?= e($label) ?>
            <span><?= (int) ($categoryCounts[$key]['total'] ?? 0) ?></span>
            <?php if (($categoryCounts[$key]['unread'] ?? 0) > 0): ?><i aria-label="unread notifications"><?= (int) $categoryCounts[$key]['unread'] ?></i><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<section class="card notifications-card">
    <?php if (!$notifications): ?>
        <div class="notifications-empty"><span>✓</span><h2>You're all caught up</h2><p class="muted">There are no notifications in this category.</p></div>
    <?php else: ?>
    <ul class="notification-list">
        <?php foreach ($notifications as $n): ?>
            <li class="notification <?= (int) $n['is_read'] ? '' : 'unread' ?>">
                <span class="notification-type-icon type-<?= e($n['category']) ?>"><?= e($categoryIcons[$n['category']] ?? '•') ?></span>
                <div class="notification-content">
                    <div class="notification-title-row">
                        <strong><?= e($n['title']) ?></strong>
                        <span class="notification-category-tag tag-<?= e($n['category']) ?>"><?= e($categories[$n['category']] ?? 'System') ?></span>
                    </div>
                    <p><?= e($n['message']) ?></p>
                    <small class="muted"><?= e(format_datetime($n['created_at'])) ?></small>
                    <?php if ($n['link']): ?> · <a href="<?= e(url($n['link'])) ?>">Open</a><?php endif; ?>
                </div>
                <?php if (!(int) $n['is_read']): ?>
                    <form method="post" action="<?= e(url('actions/notifications/mark_read.php')) ?>" class="js-mark-read-form">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm">Mark as read</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
