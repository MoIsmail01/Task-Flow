<?php
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require('forgot-password.php');
}

set_flash('info', 'Password reset links are disabled in the demonstration version.');
redirect('forgot-password.php');
