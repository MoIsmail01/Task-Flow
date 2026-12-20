<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role([ROLE_ADMIN]);
require_post('pages/users.php');
$pdo = getDB();

$targetId = post_id('user_id');

if ($targetId === (int) $user['id']) {
    set_flash('error', 'You cannot deactivate your own account.');
} else {
    $stmt = $pdo->prepare(
        "UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = :id"
    );
    $stmt->execute([':id' => $targetId]);
    if ($stmt->rowCount() > 0) {
        log_activity($pdo, (int) $user['id'], null, null, 'Toggled account status of ' . get_user_name($pdo, $targetId));
        $statusStmt = $pdo->prepare('SELECT status FROM users WHERE id = :id');
        $statusStmt->execute([':id' => $targetId]);
        notify_admins($pdo, 'User status changed', get_user_name($pdo, $targetId) . ' is now ' . $statusStmt->fetchColumn() . '.', 'pages/users.php', 'members');
        set_flash('success', 'Account status updated.');
    } else {
        set_flash('error', 'User not found.');
    }
}
redirect('pages/users.php');
