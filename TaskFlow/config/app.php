<?php
/**
 * config/app.php
 * Application-wide settings. Change these values to match your setup.
 */

define('APP_NAME', 'TaskFlow');

// URL path of the project inside htdocs. Use '' if it is served from the web root.
define('BASE_URL', '/TaskFlow');

// Seconds of inactivity before the session expires (2 hours).
define('SESSION_LIFETIME', 7200);

// Password rules (bcrypt only uses the first 72 bytes, hence the maximum).
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_MAX_LENGTH', 72);

// Role names stored in users.role
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_MEMBER', 'member');

// Change to your own timezone, e.g. 'Africa/Cairo'.
date_default_timezone_set('Africa/Cairo');
