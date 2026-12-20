<?php
/**
 * database/seed.php
 * Creates three test accounts with properly hashed passwords.
 * Run it ONCE, then DELETE this file (or at least do not deploy it).
 *
 *   Browser : http://localhost/TaskFlow/database/seed.php   (localhost only)
 *   Terminal: php database/seed.php
 */
if (PHP_SAPI !== 'cli') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit('Forbidden');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

require_once __DIR__ . '/../config/database.php';

$pdo = getDB();
$testPassword = 'Password123';

$accounts = [
    ['Admin User',      'admin@taskflow.test',   ROLE_ADMIN],
    ['Project Manager', 'manager@taskflow.test', ROLE_MANAGER],
    ['Team Member',     'member@taskflow.test',  ROLE_MEMBER],
];

$check  = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$insert = $pdo->prepare(
    'INSERT INTO users (full_name, email, password, role) VALUES (:name, :email, :password, :role)'
);

foreach ($accounts as [$name, $email, $role]) {
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        echo "SKIPPED (already exists): $email\n";
        continue;
    }
    $insert->execute([
        ':name'     => $name,
        ':email'    => $email,
        ':password' => password_hash($testPassword, PASSWORD_DEFAULT),
        ':role'     => $role,
    ]);
    echo "CREATED: $email ($role)\n";
}

echo "\nPassword for all test accounts: $testPassword\n";
echo "Now delete database/seed.php.\n";
