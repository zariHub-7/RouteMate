<?php
/**
 * includes/csrf.php
 * ---------------------------------------------------------------------
 * Small, dependency-free CSRF protection. A token is generated once
 * per session and embedded in every state-changing form. Every
 * action/* and api/* script that writes to the database calls
 * verify_csrf_token() before touching anything.
 * ---------------------------------------------------------------------
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Echoes a hidden <input> ready to drop inside any <form>. */
function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verifies a submitted token using a timing-safe comparison.
 * Call this at the top of every POST handler before any DB write.
 */
function verify_csrf_token(?string $submitted): bool
{
    if (empty($_SESSION['csrf_token']) || empty($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/** Convenience guard: kills the request with a 403 if the token is bad. */
function require_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (!verify_csrf_token($submitted)) {
        http_response_code(403);
        die('Security check failed (invalid or expired form token). Please go back and try again.');
    }
}
