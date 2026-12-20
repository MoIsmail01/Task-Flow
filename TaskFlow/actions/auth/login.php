<!-- Mohamed Ismail -->
<?php
/**
 * actions/auth/login.php
 * Handles the login form (POST only).
 */
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}
csrf_require('login.php');

$email    = strtolower(input_post('email'));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '' || !is_valid_email($email)) {
    set_flash('error', 'Please enter your email and password.');
    set_old_input(['email' => $email]);
    redirect('login.php');
}

$stmt = getDB()->prepare(
    'SELECT id, password, status FROM users WHERE email = :email LIMIT 1'
);
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

// One generic message for "unknown email" and "wrong password"
// so attackers cannot discover which emails are registered.
if (!$user || !password_verify($password, $user['password'])) {
    set_flash('error', 'Invalid email or password.');
    set_old_input(['email' => $email]);
    redirect('login.php');
}

if ($user['status'] !== 'active') {
    set_flash('error', 'Your account has been deactivated. Please contact the administrator.');
    redirect('login.php');
}

login_user($user);
if (!empty($_POST['remember_me'])) {
    create_remember_token((int) $user['id']);
} else {
    clear_remember_cookie();
}
redirect('pages/dashboard.php');
