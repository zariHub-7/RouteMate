<?php
/**
 * actions/partner-request-action.php
 * One endpoint, several operations (op=send|dismiss|accept|reject|cancel).
 * `send` is called via fetch() from matches.js and always returns JSON.
 * The others are normal form posts from partner-requests.php and
 * my-requests.php-style pages, so they redirect with a flash message.
 *
 * Accepting a request is the most important transaction in the whole
 * app: it must atomically update the request, create the Journey,
 * add both users to Journey_Participants, open a Conversation, and
 * notify both sides — or none of it happens.
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../matches.php');
require_login();
require_csrf();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$op = $_POST['op'] ?? '';

switch ($op) {

    case 'send': {
        $matchId = (int)($_POST['match_id'] ?? 0);
        $receiverId = (int)($_POST['receiver_id'] ?? 0);

        if (!$matchId || !$receiverId || $receiverId === $userId) {
            json_response(false, 'Invalid request.');
        }

        // Prevent duplicate active requests for the same match/pair.
        $dupe = $pdo->prepare(
            "SELECT partner_request_id FROM Partner_Requests
             WHERE match_id = ? AND sender_id = ? AND receiver_id = ? AND request_status = 'Pending'"
        );
        $dupe->execute([$matchId, $userId, $receiverId]);
        if ($dupe->fetch()) {
            json_response(false, 'You already sent a request for this match.');
        }

        $ins = $pdo->prepare(
            "INSERT INTO Partner_Requests (sender_id, receiver_id, match_id, request_status, sent_at)
             VALUES (?, ?, ?, 'Pending', NOW())"
        );
        $ins->execute([$userId, $receiverId, $matchId]);

        $senderName = current_user()['full_name'];
        notify($receiverId, 'Partner Request', 'New partner request', "{$senderName} sent you a partner request.");

        json_response(true, 'Partner request sent.');
    }
        break;

    case 'dismiss': {
        $matchId = (int)($_POST['match_id'] ?? 0);
        // Schema note: Route_Matches has no per-user visibility flag,
        // so "dismiss" is implemented as rejecting the match outright
        // (documented simplification — see README).
        $pdo->prepare("UPDATE Route_Matches SET match_status = 'Rejected' WHERE match_id = ?")->execute([$matchId]);
        flash('info', 'Match dismissed.');
        redirect('../matches.php');
    }
        break;

    case 'accept': {
        $partnerRequestId = (int)($_POST['partner_request_id'] ?? 0);
        accept_partner_request($pdo, $partnerRequestId, $userId);
        redirect('../partner-requests.php?tab=accepted');
    }
        break;

    case 'reject': {
        $partnerRequestId = (int)($_POST['partner_request_id'] ?? 0);
        $pr = get_owned_partner_request($pdo, $partnerRequestId, $userId, 'receiver_id');
        if ($pr) {
            $pdo->prepare("UPDATE Partner_Requests SET request_status = 'Rejected', responded_at = NOW() WHERE partner_request_id = ?")
                ->execute([$partnerRequestId]);
            notify((int)$pr['sender_id'], 'Partner Request', 'Request declined', current_user()['full_name'] . ' declined your partner request.');
            flash('info', 'Request rejected.');
        }
        redirect('../partner-requests.php?tab=received');
    }
        break;

    case 'cancel': {
        $partnerRequestId = (int)($_POST['partner_request_id'] ?? 0);
        $pr = get_owned_partner_request($pdo, $partnerRequestId, $userId, 'sender_id');
        if ($pr && $pr['request_status'] === 'Pending') {
            $pdo->prepare("UPDATE Partner_Requests SET request_status = 'Cancelled', responded_at = NOW() WHERE partner_request_id = ?")
                ->execute([$partnerRequestId]);
            flash('info', 'Request cancelled.');
        }
        redirect('../partner-requests.php?tab=sent');
    }
        break;

    default:
        json_response(false, 'Unknown operation.', [], 400);
}

/** Confirms the logged-in user is actually the sender/receiver before acting. */
function get_owned_partner_request(PDO $pdo, int $id, int $userId, string $ownerColumn): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM Partner_Requests WHERE partner_request_id = ? AND {$ownerColumn} = ?");
    $stmt->execute([$id, $userId]);
    return $stmt->fetch() ?: null;
}

/**
 * The accept-request transaction. See project brief section 20 — this
 * mirrors that example exactly: update -> create journey -> add
 * participants -> create conversation -> notify, all-or-nothing.
 */
function accept_partner_request(PDO $pdo, int $partnerRequestId, int $userId): void
{
    $pr = get_owned_partner_request($pdo, $partnerRequestId, $userId, 'receiver_id');
    if (!$pr || $pr['request_status'] !== 'Pending') {
        flash('error', 'This request is no longer available.');
        return;
    }

    $matchStmt = $pdo->prepare(
        "SELECT rm.*, cr1.request_id AS r1, cr2.request_id AS r2, cr1.pickup_location_id AS p1, cr1.drop_location_id AS d1,
                cr1.travel_date AS date1, cr1.departure_time AS time1, cr1.transport_id AS transport1,
                cr2.pickup_location_id AS p2, cr2.drop_location_id AS d2
         FROM Route_Matches rm
         JOIN Commute_Requests cr1 ON cr1.request_id = rm.request_id_1
         JOIN Commute_Requests cr2 ON cr2.request_id = rm.request_id_2
         WHERE rm.match_id = ?"
    );
    $matchStmt->execute([$pr['match_id']]);
    $match = $matchStmt->fetch();
    if (!$match) {
        flash('error', 'The underlying match could not be found.');
        return;
    }

    // Use the sender's request as the canonical route/schedule for the
    // resulting journey (either side's request is a reasonable choice
    // since the matching algorithm already confirmed they're compatible).
    $routeStmt = $pdo->prepare("SELECT route_id FROM Routes WHERE request_id = ? LIMIT 1");
    $routeStmt->execute([$match['r1']]);
    $route = $routeStmt->fetch();

    try {
        $pdo->beginTransaction();

        $pdo->prepare("UPDATE Partner_Requests SET request_status = 'Accepted', responded_at = NOW() WHERE partner_request_id = ?")
            ->execute([$partnerRequestId]);
        $pdo->prepare("UPDATE Route_Matches SET match_status = 'Matched' WHERE match_id = ?")->execute([$pr['match_id']]);
        $pdo->prepare("UPDATE Commute_Requests SET status = 'Matched' WHERE request_id IN (?, ?)")
            ->execute([$match['r1'], $match['r2']]);

        $pdo->prepare(
            "INSERT INTO Journeys (route_id, travel_date, departure_time, transport_id, status, created_by, created_at)
             VALUES (?, ?, ?, ?, 'Scheduled', ?, NOW())"
        )->execute([$route['route_id'] ?? null, $match['date1'], $match['time1'], $match['transport1'], $userId]);
        $journeyId = (int)$pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO Journey_Participants (journey_id, user_id, pickup_location_id, dropoff_location_id) VALUES (?, ?, ?, ?)"
        )->execute([$journeyId, $pr['sender_id'], $match['p1'], $match['d1']]);
        $participantStmt = $pdo->prepare(
            "INSERT INTO Journey_Participants (journey_id, user_id, pickup_location_id, dropoff_location_id) VALUES (?, ?, ?, ?)"
        );
        $participantStmt->execute([$journeyId, $userId, $match['p2'], $match['d2']]);
        $myParticipantId = (int)$pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO Conversations (journey_id, participant_id, created_by, created_at) VALUES (?, ?, ?, NOW())"
        )->execute([$journeyId, $myParticipantId, $userId]);

        notify((int)$pr['sender_id'], 'Partner Request', 'Request accepted', current_user()['full_name'] . ' accepted your partner request. Your journey is scheduled.');
        notify($userId, 'Journey', 'Journey scheduled', 'Your shared journey has been created.');

        $pdo->commit();
        flash('success', 'Request accepted — your journey has been scheduled.');
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Accept partner request failed: ' . $e->getMessage());
        flash('error', 'Could not accept this request. Please try again.');
    }
}
