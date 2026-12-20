<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_login(true);
$pdo  = getDB();
generate_deadline_notifications($pdo, (int) $user['id']);

json_response([
    'success' => true,
    'message' => 'OK',
    'data'    => ['unread' => count_unread_notifications($pdo, (int) $user['id'])],
]);
