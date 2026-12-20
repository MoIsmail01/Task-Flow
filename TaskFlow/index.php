<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect('pages/dashboard.php');
}

$pageTitle = 'Team Task & Project Management';
$bodyClass = 'landing';

require __DIR__ . '/includes/header.php';
?>
<main class="landing-content">
    <h1><?= e(APP_NAME) ?></h1>
    <p>Create projects, assign tasks, and track progress with your team on a simple Kanban board.</p>
    <div class="landing-actions">
        <a href="<?= e(url('register.php')) ?>" class="btn btn-primary">Get started</a>
        <a href="<?= e(url('login.php')) ?>" class="btn btn-outline">Log in</a>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
