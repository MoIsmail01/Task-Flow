<?php
/**
 * actions/auth/register.php
 * Handles the registration form (POST only).
 */
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}
csrf_require('register.php');

$fullName    = input_post('full_name');
$email       = strtolower(input_post('email'));
$accountType = input_post('account_type');
$password    = (string) ($_POST['password'] ?? '');          // never trimmed/modified
$confirm     = (string) ($_POST['password_confirm'] ?? '');

/* ---- Server-side validation ---- */
$errors = [];

if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
    $errors[] = 'Full name must be between 2 and 100 characters.';
}
if (!is_valid_email($email) || mb_strlen($email) > 150) {
    $errors[] = 'Please enter a valid email address.';
}
if (!is_allowed_value($accountType, ['member', 'manager'])) {
    $errors[] = 'Please choose a valid account type.';   // "admin" can never be chosen here
}
if (strlen($password) < PASSWORD_MIN_LENGTH || strlen($password) > PASSWORD_MAX_LENGTH) {
    $errors[] = 'Password must be between ' . PASSWORD_MIN_LENGTH . ' and ' . PASSWORD_MAX_LENGTH . ' characters.';
} elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    $errors[] = 'Password must contain at least one letter and one number.';
}
if ($password !== $confirm) {
    $errors[] = 'Password confirmation does not match.';
}

$pdo = getDB();

if (!$errors) {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        $errors[] = 'This email is already registered.';
    }
}

if ($errors) {
    foreach ($errors as $error) {
        set_flash('error', $error);
    }
    set_old_input(['full_name' => $fullName, 'email' => $email, 'account_type' => $accountType]);
    redirect('register.php');
}

/* ---- Create the account ---- */
$role = ($accountType === 'manager') ? ROLE_MANAGER : ROLE_MEMBER;

try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password, role)
         VALUES (:full_name, :email, :password, :role)'
    );
    $stmt->execute([
        ':full_name' => $fullName,
        ':email'     => $email,
        ':password'  => password_hash($password, PASSWORD_DEFAULT),
        ':role'      => $role,
    ]);
} catch (PDOException $e) {
    // 23000 = duplicate key (two people registered the same email at the same moment)
    if ($e->getCode() === '23000') {
        set_flash('error', 'This email is already registered.');
    } else {
        error_log('[TaskFlow] Registration failed: ' . $e->getMessage());
        set_flash('error', 'Something went wrong. Please try again later.');
    }
    set_old_input(['full_name' => $fullName, 'email' => $email, 'account_type' => $accountType]);
    redirect('register.php');
}

notify_admins($pdo, 'New user registered', $fullName . ' registered as a ' . $role . '.', 'pages/users.php', 'members');

set_flash('success', 'Account created successfully. You can log in now.');
redirect('login.php');
