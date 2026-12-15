<?php
/**
 * actions/cancel-request.php
 * Ownership is checked server-side via user_owns_row() — a user can
 * never cancel someone else's request just by changing the id in the
 * form, even if they inspect and edit the hidden input.
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../my-requests.php');
require_login();
require_csrf();

$requestId = (int)($_POST['request_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if (!user_owns_row('Commute_Requests', 'request_id', $requestId, $userId)) {
    http_response_code(403);
    die('You do not have permission to modify this request.');
}

$pdo = get_db();
$pdo->prepare("UPDATE Commute_Requests SET status = 'Cancelled' WHERE request_id = ? AND user_id = ?")
    ->execute([$requestId, $userId]);

// Any pending matches involving this request are no longer valid.
$pdo->prepare("UPDATE Route_Matches SET match_status = 'Rejected' WHERE (request_id_1 = ? OR request_id_2 = ?) AND match_status = 'Pending'")
    ->execute([$requestId, $requestId]);

flash('success', 'Commute request cancelled.');
redirect('../my-requests.php?status=Cancelled');
