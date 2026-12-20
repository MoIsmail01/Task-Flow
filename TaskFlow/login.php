<!-- Mohamed Ismail -->
<?php
require_once __DIR__ . '/includes/auth.php';

// Already logged in? Go straight to the dashboard.
if (current_user() !== null) {
    redirect('pages/dashboard.php');
}

$old       = pull_old_input();
$pageTitle = 'Login';
$bodyClass = 'auth-page';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];

require __DIR__ . '/includes/header.php';
?>
<main class="auth-card">
    <a href="<?= e(url('index.php')) ?>" class="auth-brand"><?= e(APP_NAME) ?></a>
    <h1>Welcome back</h1>
    <p class="auth-subtitle">Log in to manage your projects and tasks.</p>

    <?= render_flash() ?>

    <form action="<?= e(url('actions/auth/login.php')) ?>" method="post" novalidate data-validate>
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= e($old['email'] ?? '') ?>" required autofocus>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <div class="auth-options">
            <label class="remember-label">
                <input type="checkbox" name="remember_me" value="1" class="remember-checkbox" <?= !empty($old['remember_me']) ? 'checked' : '' ?>>
                Remember me
            </label>
            <a href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
    </form>

    <p class="auth-footer">
        Don't have an account? <a href="<?= e(url('register.php')) ?>">Create one</a>
    </p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
