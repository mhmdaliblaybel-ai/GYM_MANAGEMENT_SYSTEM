<?php
/**
 * logout.php
 * Destroys the session completely and returns to the login page.
 */
require_once __DIR__ . '/session.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Start a fresh session only to show the goodbye message
session_start();
set_flash('success', 'You have been logged out. See you at the next session!');
redirect('login.php');
