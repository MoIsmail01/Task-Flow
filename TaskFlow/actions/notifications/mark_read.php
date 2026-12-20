<?php
require_once __DIR__ . '/../../includes/auth.php';

$ajax = is_ajax_request();
$user = require_login($ajax);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $ajax ? json_response(['success' => false, 'message' => 'Method not allowed.'], 405) : redirect('pages/notifications.php');
}
csrf_require('pages/notifications.php');

$pdo = getDB();
$id  = post_id('id');

if ($id) {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :u')
        ->execute([':id' => $id, ':u' => (int) $user['id']]);
} elseif (($_POST['all'] ?? '') === '1') {
    $category = (string) ($_POST['category'] ?? 'all');
    if (in_array($category, ['comments', 'tasks', 'projects', 'members', 'system'], true)) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :u AND category = :category')
            ->execute([':u' => (int) $user['id'], ':category' => $category]);
    } else {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :u')
            ->execute([':u' => (int) $user['id']]);
    }
}

if ($ajax) {
    json_response([
        'success' => true,
        'message' => 'Marked as read.',
        'data'    => ['unread' => count_unread_notifications($pdo, (int) $user['id'])],
    ]);
}
set_flash('success', 'Marked as read.');
$category = (string) ($_POST['category'] ?? 'all');
redirect('pages/notifications.php' . (in_array($category, ['comments', 'tasks', 'projects', 'members', 'system'], true) ? '?category=' . $category : ''));
