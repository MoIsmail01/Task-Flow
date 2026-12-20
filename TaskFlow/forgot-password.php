<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle='Forgot Password'; $bodyClass='auth-page'; $extraCss=['auth.css'];
require __DIR__ . '/includes/header.php';
?>
<main class="auth-card">
    <a href="<?= e(url('index.php')) ?>" class="auth-brand"><?= e(APP_NAME) ?></a>
    <h1>Forgot your password?</h1>
    <p class="auth-subtitle">Enter your account email to submit a password reset request.</p>
    <?= render_flash() ?>
    <form action="<?= e(url('actions/auth/forgot-password.php')) ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" class="form-control" maxlength="150" required autofocus></div>
        <button type="submit" class="btn btn-primary btn-block">Submit request</button>
    </form>
    <p class="auth-footer"><a href="<?= e(url('login.php')) ?>">Back to login</a></p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
