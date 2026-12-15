<?php
/**
 * actions/block-user.php
 * UNIQUE(blocker_id, blocked_id) in the schema already prevents a
 * duplicate block row; we still pre-check so we can show a friendly
 * message instead of a raw duplicate-key error.
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../matches.php');
require_login();
require_csrf();

$blockerId = (int)$_SESSION['user_id'];
$blockedId = (int)($_POST['blocked_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

if (!$blockedId || $blockedId === $blockerId) {
    flash('error', 'Invalid user to block.');
    redirect('../matches.php');
}

$pdo = get_db();
$dupe = $pdo->prepare("SELECT 1 FROM Blocked_Users WHERE blocker_id = ? AND blocked_id = ?");
$dupe->execute([$blockerId, $blockedId]);
if (!$dupe->fetch()) {
    $pdo->prepare("INSERT INTO Blocked_Users (blocker_id, blocked_id, reason, blocked_at) VALUES (?, ?, ?, NOW())")
        ->execute([$blockerId, $blockedId, $reason ?: null]);

    // Any pending match/partner-request between the two is closed out
    // immediately so a blocked user disappears from matches right away.
    $pdo->prepare(
        "UPDATE Route_Matches SET match_status = 'Rejected' WHERE match_status = 'Pending' AND match_id IN (
            SELECT match_id FROM (
                SELECT rm.match_id FROM Route_Matches rm
                JOIN Commute_Requests cr1 ON cr1.request_id = rm.request_id_1
                JOIN Commute_Requests cr2 ON cr2.request_id = rm.request_id_2
                WHERE (cr1.user_id = ? AND cr2.user_id = ?) OR (cr1.user_id = ? AND cr2.user_id = ?)
            ) t
        )"
    )->execute([$blockerId, $blockedId, $blockedId, $blockerId]);

    $pdo->prepare(
        "UPDATE Partner_Requests SET request_status = 'Cancelled' WHERE request_status = 'Pending' AND
         ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))"
    )->execute([$blockerId, $blockedId, $blockedId, $blockerId]);
}

flash('success', 'User blocked. They can no longer message you, send requests, or appear in your matches.');
redirect($_SERVER['HTTP_REFERER'] ?? '../safety-centre.php');
