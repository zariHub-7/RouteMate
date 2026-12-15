<?php
/**
 * config/database.php
 * ---------------------------------------------------------------------
 * Single, centralized place that opens the PDO connection to MySQL.
 * Every other file gets the connection by calling get_db() — nobody
 * else is allowed to open its own connection or write raw SQL with
 * string concatenation.
 *
 * Credentials are read from environment variables when present (so a
 * real deployment never has secrets in source control), and fall back
 * to sane local XAMPP/MAMP defaults so the project runs out of the box
 * for grading/demo purposes.
 * ---------------------------------------------------------------------
 */

// Local defaults — change these to match your MySQL setup, or better,
// set them as real environment variables (DB_HOST, DB_NAME, DB_USER,
// DB_PASS) so this file never has to change per machine.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'routemate');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

/**
 * BASE_URL — the project's own web-accessible path, computed
 * automatically instead of hard-coded.
 *
 * This project can live at http://localhost/routemate/,
 * http://localhost/ROUTEMATE/, or at a real domain root — the folder
 * name is whatever you named it in htdocs. Hard-coding "/routemate"
 * into every <link>/<script>/<img> tag would break the moment someone
 * renames the folder or deploys to a domain root. Instead, we compare
 * this file's real filesystem location to the web server's document
 * root, which gives the correct base path no matter where the project
 * sits or how deep the current page is (root-level page vs admin/*).
 */
if (!defined('BASE_URL')) {
    $projectRoot = realpath(__DIR__ . '/..');                 // the routemate/ folder itself
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? $projectRoot);
    $relative = str_replace('\\', '/', substr($projectRoot, strlen($docRoot)));
    define('BASE_URL', rtrim($relative, '/')); // e.g. "/ROUTEMATE" or "" if served from the domain root
}

/**
 * Returns a shared PDO instance (created once per request).
 * Uses prepared-statement-friendly defaults and throws exceptions on
 * error instead of failing silently.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // fail loudly, not silently
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows as associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                    // use REAL prepared statements
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Never leak credentials or raw exception details to the browser.
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        die('RouteMate is temporarily unavailable. Please try again shortly.');
    }

    return $pdo;
}
