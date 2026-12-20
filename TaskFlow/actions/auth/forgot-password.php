<?php
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('forgot-password.php');
}

csrf_require('forgot-password.php');

// Demo-only behavior: keep the Forgot Password interface, but do not send
// emails or create reset tokens. The confirmation is intentionally generic.
set_flash('success', 'Your request has been received successfully.');
redirect('forgot-password.php');
