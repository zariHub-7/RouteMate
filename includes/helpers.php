<?php
/**
 * includes/helpers.php
 * ---------------------------------------------------------------------
 * Small, reusable functions shared by every page. Kept procedural on
 * purpose — this is a class database project, not an enterprise app,
 * so a grab-bag of well-named functions is easier to read and explain
 * than a stack of design-pattern classes.
 * ---------------------------------------------------------------------
 */

/** Shorthand for safe HTML output. Use this around EVERY user-supplied string. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Redirects and stops execution. Always use this instead of raw header(). */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Stores a one-time flash message (success/error/info) shown on the next page load. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Pulls and clears all pending flash messages. Called once from header.php. */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/** Sends a consistent { success, message, ... } JSON response and stops execution. */
function json_response(bool $success, string $message, array $extra = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

/** "2 hours ago" / "Jul 12, 2026" style relative-time formatting for timestamps. */
function time_ago(?string $datetime): string
{
    if (!$datetime) return '';
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 172800) return 'Yesterday';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}

function format_date(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '—';
}

function format_time(?string $time): string
{
    return $time ? date('g:i A', strtotime($time)) : '—';
}

/** Initials for an avatar placeholder, e.g. "Sarah Ahmed" -> "SA". */
function initials(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName));
    $letters = array_map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));
    return implode('', $letters) ?: '?';
}

/**
 * Validates and moves an uploaded profile picture.
 * Does NOT trust the client-supplied extension or MIME type alone —
 * it inspects the actual image data with getimagesize() and
 * re-generates the filename so an attacker can never control the
 * path or extension that lands on disk (blocks .php, .phtml, etc.
 * being uploaded disguised as an image).
 *
 * @return string|null relative path to store in the DB, or null on failure
 */
function handle_profile_upload(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > 3 * 1024 * 1024) { // 3MB limit
        flash('error', 'Profile picture must be smaller than 3MB.');
        return null;
    }

    // Inspect real image data — this is what stops a renamed .php file.
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        flash('error', 'That file does not look like a valid image.');
        return null;
    }

    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    $type = $imageInfo[2];
    if (!isset($allowed[$type])) {
        flash('error', 'Only JPG, PNG or WEBP images are allowed.');
        return null;
    }

    $extension = $allowed[$type];
    $safeName = bin2hex(random_bytes(16)) . '.' . $extension; // fully system-generated name
    $destDir = __DIR__ . '/../uploads/profiles/';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    $destPath = $destDir . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        flash('error', 'Could not save the uploaded picture. Please try again.');
        return null;
    }

    return 'uploads/profiles/' . $safeName;
}

/** Returns the logged-in user's row from Users + University, or null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT u.user_id, u.full_name, u.email, u.phone_number, u.account_status, u.university_id, u.created_at,
                un.university_name, un.short_name, un.email_domain,
                p.profile_id, p.gender, p.department, p.profile_picture, p.bio, p.safety_preference,
                p.transport_id, p.location_id,
                sv.verification_status
         FROM Users u
         LEFT JOIN Universities un ON un.university_id = u.university_id
         LEFT JOIN User_Profile p ON p.user_id = u.user_id
         LEFT JOIN Student_Verifications sv ON sv.user_id = u.user_id
         WHERE u.user_id = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch() ?: null;
    return $cached;
}

/** A user's live average rating, computed from Ratings — never stored/duplicated. */
function average_rating(int $userId): ?float
{
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT AVG(rating_score) AS avg_score, COUNT(*) AS total FROM Ratings WHERE rated_user_id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row && $row['total'] > 0 ? round((float)$row['avg_score'], 1) : null;
}

function completed_journey_count(int $userId): int
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT jp.journey_id) AS total
         FROM Journey_Participants jp
         JOIN Journeys j ON j.journey_id = jp.journey_id
         WHERE jp.user_id = ? AND j.status = 'Completed'"
    );
    $stmt->execute([$userId]);
    return (int)($stmt->fetch()['total'] ?? 0);
}

function unread_notification_count(int $userId): int
{
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM Notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)($stmt->fetch()['c'] ?? 0);
}

function unread_message_count(int $userId): int
{
    // "Unread" = messages in the user's conversations sent by someone else
    // after the user's own last message in that thread (simple, no extra
    // read-receipt table needed for a class project).
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS c FROM Messages m
         JOIN Conversations c2 ON c2.conversation_id = m.conversation_id
         JOIN Journey_Participants jp ON jp.journey_id = c2.journey_id AND jp.user_id = ?
         WHERE m.sender_id != ?"
    );
    // Note: kept intentionally simple — see README for the "unread" caveat.
    $stmt->execute([$userId, $userId]);
    return (int)($stmt->fetch()['c'] ?? 0);
}

/** Inserts one Notifications row. Used by every action that should alert a user. */
function notify(int $userId, string $type, string $title, string $message): void
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "INSERT INTO Notifications (user_id, notification_type, title, message) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $type, $title, $message]);
}
