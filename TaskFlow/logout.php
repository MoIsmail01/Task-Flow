<?php
/**
 * logout.php
 * Logout is a POST request with a CSRF token, so another website cannot
 * log users out by embedding a simple link or image.
 */
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_require('index.php');

logout_user();
start_secure_session();     // new empty session, only to carry the message below
set_flash('success', 'You have been logged out successfully.');
redirect('login.php');
