<?php
/**
 * api/fetch-messages.php
 * Polled every few seconds by messages.js. GET is fine here — this
 * endpoint only reads data, it never mutates anything, so it doesn't
 * need CSRF protection (CSRF matters for state-changing requests).
 */
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
if (!is_logged_in()) json_response(false, 'You must be logged in.', [], 401);

$userId = (int)$_SESSION['user_id'];
$conversationId = (int)($_GET['conversation_id'] ?? 0);
$afterId = (int)($_GET['after_id'] ?? 0);

$pdo = get_db();
$check = $pdo->prepare(
    "SELECT 1 FROM Conversations c
     JOIN Journey_Participants jp ON jp.journey_id = c.journey_id AND jp.user_id = ?
     WHERE c.conversation_id = ?"
);
$check->execute([$userId, $conversationId]);
if (!$check->fetch()) {
    json_response(false, 'You do not have access to this conversation.', [], 403);
}

$stmt = $pdo->prepare("SELECT * FROM Messages WHERE conversation_id = ? AND message_id > ? ORDER BY sent_at ASC");
$stmt->execute([$conversationId, $afterId]);

$messages = array_map(function ($m) use ($userId) {
    return [
        'message_id' => (int)$m['message_id'],
        // Escaped here (server-side) so the client never has to trust raw text as HTML.
        'message_html' => htmlspecialchars($m['message_text'], ENT_QUOTES, 'UTF-8'),
        'is_mine' => (int)$m['sender_id'] === $userId,
        'sent_at_display' => date('g:i A', strtotime($m['sent_at'])),
    ];
}, $stmt->fetchAll());

json_response(true, 'OK', ['messages' => $messages]);
