<?php
require_once __DIR__ . '/../includes/auth.php';

$user  = require_role([ROLE_ADMIN]);
$users = get_all_users(getDB());

$pageTitle = 'User Management';
$useLayout = true;
$extraCss  = ['projects.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>User Management</h1></div>

<section class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $isSelf = (int) $u['id'] === (int) $user['id']; ?>
                <tr>
                    <td><?= e($u['full_name']) ?><?= $isSelf ? ' <small class="muted">(you)</small>' : '' ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <form method="post" action="<?= e(url('actions/users/update_role.php')) ?>" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <select name="role" class="form-control" <?= $isSelf ? 'disabled' : '' ?>>
                                <?php foreach ([ROLE_ADMIN, ROLE_MANAGER, ROLE_MEMBER] as $r): ?>
                                    <option value="<?= e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$isSelf): ?><button type="submit" class="btn btn-outline btn-sm">Save</button><?php endif; ?>
                        </form>
                    </td>
                    <td><?= badge($u['status']) ?></td>
                    <td><?= e(format_date($u['created_at'])) ?></td>
                    <td>
                        <?php if (!$isSelf): ?>
                            <form method="post" action="<?= e(url('actions/users/toggle_status.php')) ?>"
                                  data-confirm="<?= $u['status'] === 'active' ? 'Deactivate this account?' : 'Activate this account?' ?>">
                                <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-primary' ?>">
                                    <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
