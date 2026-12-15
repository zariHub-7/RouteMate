<?php
/**
 * includes/auth.php
 * ---------------------------------------------------------------------
 * Boots the session with hardened settings, then provides the guard
 * functions every protected page starts with:
 *
 *   require_once __DIR__ . '/includes/auth.php';
 *   require_login();
 *
 * This file is the ONLY place session_start() is called, so cookie
 * settings stay consistent across the whole app.
 * ---------------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,     // JavaScript can never read the session cookie
        'samesite' => 'Lax',    // basic CSRF-via-cookie mitigation
        // 'secure' => true,     // uncomment once served over HTTPS
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

/** True if someone is logged in (student or admin). */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Sends anonymous visitors to the login page, preserving where they were headed. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
        redirect('login.php');
    }
}

/** True if the logged-in user also has an Administrator row. */
function is_admin(): bool
{
    if (!is_logged_in()) {
        return false;
    }
    if (isset($_SESSION['is_admin'])) {
        return (bool)$_SESSION['is_admin'];
    }
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT admin_id FROM Administrator WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $_SESSION['is_admin'] = (bool)$stmt->fetch();
    return $_SESSION['is_admin'];
}

/** Protects every file under /admin — typing the URL is never enough. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('You do not have permission to view this page.');
    }
}

/**
 * Logs a user in: regenerates the session ID (fixes session fixation),
 * stores the minimal identifying data, and clears any stale admin flag.
 */
function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['is_admin']); // recomputed lazily by is_admin()
}

/** Destroys the session completely (logout). */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie('PHPSESSID', '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Ownership check used by every "edit/cancel my own record" action —
 * confirms $userId actually owns the row before it's touched.
 * $table/$idColumn are never user-supplied, only called with fixed
 * literals from within the codebase, so there is no injection risk.
 */
function user_owns_row(string $table, string $idColumn, int $rowId, int $userId): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT user_id FROM {$table} WHERE {$idColumn} = ? LIMIT 1");
    $stmt->execute([$rowId]);
    $row = $stmt->fetch();
    return $row && (int)$row['user_id'] === $userId;
}
