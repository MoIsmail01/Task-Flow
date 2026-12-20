<?php
/**
 * includes/csrf.php
 * CSRF protection. Every state-changing request (POST) must carry a token
 * that matches the one stored in the user's session.
 *
 * - Normal forms : <?= csrf_field() ?>  inside the <form>
 * - fetch()/AJAX : JavaScript reads the <meta name="csrf-token"> tag and sends
 *                  it in the "X-CSRF-Token" header.
 */

/** Get (or create) the token for the current session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Meta tag used by JavaScript (placed in <head> by header.php). */
function csrf_meta(): string
{
    return '<meta name="csrf-token" content="' . e(csrf_token()) . '">';
}

/** Does the token sent with this request match the session token? */
function csrf_is_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    return is_string($sent)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

/**
 * Stop the request if the token is invalid.
 * @param string|null $redirectTo page to return to (normal forms). AJAX gets JSON.
 */
function csrf_require(?string $redirectTo = null): void
{
    if (csrf_is_valid()) {
        return;
    }

    if (is_ajax_request()) {
        json_response([
            'success' => false,
            'message' => 'Invalid or missing security token. Please refresh the page.',
        ], 419);
    }

    if ($redirectTo !== null) {
        set_flash('error', 'Your session expired or the form was invalid. Please try again.');
        redirect($redirectTo);
    }

    http_response_code(419);
    exit('Invalid security token.');
}
