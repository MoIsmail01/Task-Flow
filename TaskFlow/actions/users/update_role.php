<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_ADMIN]);
require_post('pages/users.php');
$pdo = getDB();

$targetId = post_id('user_id');
$role     = input_post('role');

if ($targetId === (int) $user['id']) {
    set_flash('error', 'You cannot change your own role.');
} elseif (!is_allowed_value($role, [ROLE_ADMIN, ROLE_MANAGER, ROLE_MEMBER])) {
    set_flash('error', 'Invalid role.');
} else {
    $stmt = $pdo->prepare('UPDATE users SET role = :r WHERE id = :id');
    $stmt->execute([':r' => $role, ':id' => $targetId]);
    if ($stmt->rowCount() > 0) {
        log_activity($pdo, (int) $user['id'], null, null,
            'Changed role of ' . get_user_name($pdo, $targetId) . ' to ' . $role);
        notify_admins($pdo, 'User role changed', get_user_name($pdo, $targetId) . ' now has the ' . $role . ' role.', 'pages/users.php', 'members');
        set_flash('success', 'Role updated.');
    } else {
        set_flash('info', 'No change was made.');
    }
}
redirect('pages/users.php');
