<?php
require_once __DIR__ . '/../../includes/auth.php';

$user = require_login();
require_post('pages/profile.php');
$pdo = getDB();

$fullName    = input_post('full_name');
$current     = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirm     = (string) ($_POST['new_password_confirm'] ?? '');
$errors      = [];

if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
    $errors[] = 'Full name must be between 2 and 100 characters.';
}

$newHash = null;
if ($newPassword !== '') {
    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = :id');
    $stmt->execute([':id' => (int) $user['id']]);
    if (!password_verify($current, (string) $stmt->fetchColumn())) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($newPassword) < PASSWORD_MIN_LENGTH || strlen($newPassword) > PASSWORD_MAX_LENGTH
        || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
        $errors[] = 'New password must be ' . PASSWORD_MIN_LENGTH . '-' . PASSWORD_MAX_LENGTH . ' characters with a letter and a number.';
    }
    if ($newPassword !== $confirm) {
        $errors[] = 'New password confirmation does not match.';
    }
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
}

if ($errors) {
    foreach ($errors as $error) { set_flash('error', $error); }
    redirect('pages/profile.php');
}

if ($newHash !== null) {
    $pdo->prepare('UPDATE users SET full_name = :n, password = :p WHERE id = :id')
        ->execute([':n' => $fullName, ':p' => $newHash, ':id' => (int) $user['id']]);
} else {
    $pdo->prepare('UPDATE users SET full_name = :n WHERE id = :id')
        ->execute([':n' => $fullName, ':id' => (int) $user['id']]);
}

set_flash('success', 'Profile updated successfully.');
redirect('pages/profile.php');
