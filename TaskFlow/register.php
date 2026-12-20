<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect('pages/dashboard.php');
}

$old       = pull_old_input();
$pageTitle = 'Register';
$bodyClass = 'auth-page';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];

require __DIR__ . '/includes/header.php';
?>
<main class="auth-card">
    <a href="<?= e(url('index.php')) ?>" class="auth-brand"><?= e(APP_NAME) ?></a>
    <h1>Create your account</h1>
    <p class="auth-subtitle">Start organizing your team's work in minutes.</p>

    <?= render_flash() ?>

    <form action="<?= e(url('actions/auth/register.php')) ?>" method="post" novalidate data-validate>
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" class="form-control"
                   value="<?= e($old['full_name'] ?? '') ?>" maxlength="100" required autofocus>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= e($old['email'] ?? '') ?>" maxlength="150" required>
        </div>

        <div class="form-group">
            <label for="account_type">Account type</label>
            <select id="account_type" name="account_type" class="form-control" required>
                <option value="member"  <?= ($old['account_type'] ?? 'member') === 'member'  ? 'selected' : '' ?>>Team Member</option>
                <option value="manager" <?= ($old['account_type'] ?? '') === 'manager' ? 'selected' : '' ?>>Project Manager</option>
            </select>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" data-password-rule
                   minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="<?= PASSWORD_MAX_LENGTH ?>" required>
            <small class="form-hint">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</small>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm" class="form-control" data-match="#password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create account</button>
    </form>

    <p class="auth-footer">
        Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a>
    </p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
