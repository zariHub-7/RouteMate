<?php
/**
 * actions/journey-action.php
 * Every operation first confirms the caller is actually a participant
 * of the journey (never trusts the journey_id alone) before changing
 * anything.
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../journeys.php');
require_login();
require_csrf();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$journeyId = (int)($_POST['journey_id'] ?? 0);
$op = $_POST['op'] ?? '';

$memberCheck = $pdo->prepare("SELECT 1 FROM Journey_Participants WHERE journey_id = ? AND user_id = ?");
$memberCheck->execute([$journeyId, $userId]);
if (!$memberCheck->fetch()) {
    http_response_code(403);
    die('You are not part of this journey.');
}

$otherParticipants = $pdo->prepare("SELECT user_id FROM Journey_Participants WHERE journey_id = ? AND user_id != ?");
$otherParticipants->execute([$journeyId, $userId]);
$others = array_column($otherParticipants->fetchAll(), 'user_id');

switch ($op) {
    case 'start':
        $pdo->prepare("UPDATE Journeys SET status = 'In Progress' WHERE journey_id = ? AND status = 'Scheduled'")->execute([$journeyId]);
        foreach ($others as $oid) notify($oid, 'Journey', 'Journey started', 'Your shared journey has started.');
        flash('success', 'Journey started. Travel safely!');
        break;

    case 'complete':
        $pdo->prepare("UPDATE Journeys SET status = 'Completed' WHERE journey_id = ? AND status = 'In Progress'")->execute([$journeyId]);
        // Mark the originating requests as Completed too, closing the loop.
        $pdo->prepare(
            "UPDATE Commute_Requests cr JOIN Journey_Participants jp ON jp.user_id = cr.user_id
             SET cr.status = 'Completed' WHERE jp.journey_id = ? AND cr.status = 'Matched'"
        )->execute([$journeyId]);
        foreach ($others as $oid) notify($oid, 'Journey', 'Journey completed', 'Your journey has been marked complete. Don\'t forget to rate your partner!');
        flash('success', 'Journey marked complete. You can now rate your partner.');
        break;

    case 'cancel':
        $pdo->prepare("UPDATE Journeys SET status = 'Cancelled' WHERE journey_id = ?")->execute([$journeyId]);
        foreach ($others as $oid) notify($oid, 'Journey', 'Journey cancelled', 'A shared journey you were part of has been cancelled.');
        flash('info', 'Journey cancelled.');
        break;

    case 'leave':
        $pdo->prepare("DELETE FROM Journey_Participants WHERE journey_id = ? AND user_id = ?")->execute([$journeyId, $userId]);
        foreach ($others as $oid) notify($oid, 'Journey', 'Participant left', current_user()['full_name'] . ' left the journey.');
        flash('info', 'You left the journey.');
        redirect('../journeys.php');

    default:
        flash('error', 'Unknown journey action.');
}

redirect('../journey-details.php?id=' . $journeyId);
