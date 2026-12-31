<?php
/**
 * session.php
 * Included at the top of EVERY page.
 *  - starts a secure session
 *  - loads the database connection and helper functions
 *  - provides access-control functions (require_login, require_admin, require_member)
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('ELITEGYMSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                  // JavaScript cannot read the cookie
        'samesite' => 'Lax',                 // basic CSRF protection
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// Auto-logout after a period of inactivity
if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    set_flash('info', 'You were logged out after a period of inactivity.');
}
$_SESSION['last_activity'] = time();

/* ---------------- Authentication helpers ---------------- */

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

/** Save the user in the session after a successful login / registration. */
function login_user(array $user): void
{
    global $pdo;
    session_regenerate_id(true);            // prevents session fixation
    $_SESSION['user_id']   = (int)$user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];
    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')->execute([$user['user_id']]);
}

/** Page needs any logged-in user. */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access that page.');
        redirect('login.php?next=' . urlencode(basename($_SERVER['PHP_SELF'])));
    }
}

/** Page needs an administrator. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'Access denied: administrators only.');
        redirect('dashboard.php');
    }
}

/**
 * Page needs a member. Returns the member row so pages can use it directly.
 */
function require_member(): array
{
    require_login();
    if (is_admin()) {
        set_flash('info', 'That page is for members. You are logged in as an administrator.');
        redirect('admin.php');
    }
    $member = get_member_by_user(current_user_id());
    if (!$member) {
        session_destroy();
        redirect('login.php');
    }
    return $member;
}
