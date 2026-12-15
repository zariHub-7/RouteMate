<?php
/**
 * api/mark-notification-read.php
 * JSON counterpart to actions/notification-action.php's mark_read op,
 * kept as its own endpoint per the project's api/ convention so a
 * future JS notification dropdown can call it without a page reload.
 */
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
if (!is_logged_in()) json_response(false, 'You must be logged in.', [], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(false, 'Invalid request method.', [], 405);
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) json_response(false, 'Security check failed.', [], 403);

$userId = (int)$_SESSION['user_id'];
$notificationId = (int)($_POST['notification_id'] ?? 0);

$pdo = get_db();
$stmt = $pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
$stmt->execute([$notificationId, $userId]);

json_response(true, 'Marked as read.', ['unread_count' => unread_notification_count($userId)]);
