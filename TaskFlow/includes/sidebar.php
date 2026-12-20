<?php
/**
 * includes/sidebar.php
 * Sidebar + top bar. Included by header.php when $useLayout = true.
 * It opens <div.app-shell>, <div.app-content> and <main>; footer.php closes them.
 */
$pdo        = getDB();
$user       = $user ?? require_login();
$activePage = $activePage ?? basename($_SERVER['SCRIPT_NAME']);

generate_deadline_notifications($pdo, (int) $user['id']);
$unreadCount = count_unread_notifications($pdo, (int) $user['id']);

$allRoles = [ROLE_ADMIN, ROLE_MANAGER, ROLE_MEMBER];
$navItems = [
    ['dashboard.php',     'Dashboard',     '▦', $allRoles],
    ['projects.php',      'Projects',      '📁', $allRoles],
    ['kanban.php',        'Kanban Board',  '🗂', $allRoles],
    ['tasks.php',         'Tasks',         '✔', $allRoles],
    ['notifications.php', 'Notifications', '🔔', $allRoles],
    ['profile.php',       'Profile',       '👤', $allRoles],
    ['users.php',         'Users',         '⚙', [ROLE_ADMIN]],
];
?>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a href="<?= e(url('pages/dashboard.php')) ?>" class="sidebar-brand"><?= e(APP_NAME) ?></a>

        <nav class="sidebar-nav">
<?php foreach ($navItems as [$file, $label, $icon, $roles]): ?>
<?php if (in_array($user['role'], $roles, true)): ?>
            <a href="<?= e(url('pages/' . $file)) ?>" class="nav-link <?= $activePage === $file ? 'active' : '' ?>">
                <span><?= $icon ?> <?= e($label) ?></span>
<?php if ($file === 'notifications.php'): ?>
                <span class="badge-count" id="notifBadge" <?= $unreadCount > 0 ? '' : 'hidden' ?>><?= $unreadCount ?></span>
<?php endif; ?>
            </a>
<?php endif; ?>
<?php endforeach; ?>
        </nav>

        <div class="sidebar-user">
            <strong><?= e($user['full_name']) ?></strong>
            <?= badge($user['role']) ?>
            <form action="<?= e(url('logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-block btn-sm">Log out</button>
            </form>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-content">
        <header class="topbar">
            <button type="button" class="icon-btn" id="menuToggle" aria-label="Open menu">☰</button>
            <span class="topbar-title"><?= e($pageTitle) ?></span>
            <button type="button" class="icon-btn theme-toggle" id="themeToggle" onclick="toggleTaskFlowTheme()" aria-label="Switch to light mode" title="Switch to light mode"><span class="theme-toggle-icon" aria-hidden="true">☀</span></button>
            <a href="<?= e(url('pages/notifications.php')) ?>" class="icon-btn" aria-label="Notifications">🔔</a>
        </header>
        <main class="page">
            <?= render_flash() ?>
