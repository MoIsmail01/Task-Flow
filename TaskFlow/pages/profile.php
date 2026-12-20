<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();

$pageTitle = 'Profile';
$useLayout = true;
$extraCss  = ['projects.css'];
$extraJs   = ['validation.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>My Profile</h1></div>

<form class="card form-card" method="post" action="<?= e(url('actions/auth/update_profile.php')) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <p>Role: <?= badge($user['role']) ?> &nbsp; Email: <strong><?= e($user['email']) ?></strong></p>

    <div class="form-group">
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" maxlength="100" required value="<?= e($user['full_name']) ?>">
    </div>

    <h2>Change password <small class="muted">(optional)</small></h2>
    <div class="form-group">
        <label for="current_password">Current password</label>
        <input type="password" id="current_password" name="current_password" class="form-control">
    </div>
    <div class="form-group">
        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="new_password" class="form-control" maxlength="<?= PASSWORD_MAX_LENGTH ?>">
    </div>
    <div class="form-group">
        <label for="new_password_confirm">Confirm new password</label>
        <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control" data-match="#new_password">
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Save changes</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
