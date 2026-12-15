<?php
/**
 * api/send-message.php
 * Checks session + CSRF + conversation membership before inserting.
 * Always returns JSON — this is called via fetch() from messages.js.
 */
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
if (!is_logged_in()) json_response(false, 'You must be logged in.', [], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(false, 'Invalid request method.', [], 405);
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) json_response(false, 'Security check failed.', [], 403);

$userId = (int)$_SESSION['user_id'];
$conversationId = (int)($_POST['conversation_id'] ?? 0);
$text = trim($_POST['message_text'] ?? '');

if ($text === '' || mb_strlen($text) > 1000) {
    json_response(false, 'Message must be between 1 and 1000 characters.');
}

$pdo = get_db();

// Membership check: the conversation's journey must include this user.
$check = $pdo->prepare(
    "SELECT 1 FROM Conversations c
     JOIN Journey_Participants jp ON jp.journey_id = c.journey_id AND jp.user_id = ?
     WHERE c.conversation_id = ?"
);
$check->execute([$userId, $conversationId]);
if (!$check->fetch()) {
    json_response(false, 'You do not have access to this conversation.', [], 403);
}

$insert = $pdo->prepare("INSERT INTO Messages (conversation_id, sender_id, message_text, sent_at) VALUES (?, ?, ?, NOW())");
$insert->execute([$conversationId, $userId, $text]);

// Notify the other participant(s).
$others = $pdo->prepare(
    "SELECT jp2.user_id FROM Conversations c
     JOIN Journey_Participants jp2 ON jp2.journey_id = c.journey_id AND jp2.user_id != ?
     WHERE c.conversation_id = ?"
);
$others->execute([$userId, $conversationId]);
$senderName = current_user()['full_name'];
foreach ($others->fetchAll() as $row) {
    notify((int)$row['user_id'], 'Message', 'New message', "{$senderName} sent you a message.");
}

json_response(true, 'Message sent.');
