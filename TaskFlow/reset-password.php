<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Password Reset';
$bodyClass = 'auth-page';
$extraCss = ['auth.css'];

require __DIR__ . '/includes/header.php';
?>
<main class="auth-card">
    <a href="<?= e(url('index.php')) ?>" class="auth-brand"><?= e(APP_NAME) ?></a>
    <h1>Password reset unavailable</h1>
    <p class="auth-subtitle">
        Password reset is displayed for demonstration purposes only.
        Email delivery and reset links are disabled in this version.
    </p>
    <a class="btn btn-primary btn-block" href="<?= e(url('forgot-password.php')) ?>">Back to Forgot Password</a>
    <p class="auth-footer"><a href="<?= e(url('login.php')) ?>">Back to login</a></p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
