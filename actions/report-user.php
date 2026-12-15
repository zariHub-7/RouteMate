<?php
/**
 * actions/report-user.php
 * reporter_id is NEVER read from the form — always the session user,
 * exactly as the brief requires ("the user should not be able to
 * manipulate reporter_id through the frontend").
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../report.php');
require_login();
require_csrf();

$reporterId = (int)$_SESSION['user_id'];
$reportedId = (int)($_POST['reported_user_id'] ?? 0);
$reason = trim($_POST['report_reason'] ?? '');
$description = trim($_POST['report_description'] ?? '');

$validReasons = ['Harassment', 'Fake identity', 'Unsafe behaviour', 'Inappropriate messages', 'Fraud', 'Repeated cancellation', 'Discrimination', 'Other'];
if (!$reportedId || $reportedId === $reporterId || !in_array($reason, $validReasons, true) || $description === '') {
    flash('error', 'Please fill in a valid report reason and description.');
    redirect('../report.php');
}

$pdo = get_db();
$exists = $pdo->prepare("SELECT 1 FROM Users WHERE user_id = ?");
$exists->execute([$reportedId]);
if (!$exists->fetch()) {
    flash('error', 'That user could not be found.');
    redirect('../report.php');
}

$pdo->prepare(
    "INSERT INTO User_Reports (reporter_id, reported_user_id, report_reason, report_description, report_status, reported_date)
     VALUES (?, ?, ?, ?, 'Pending', NOW())"
)->execute([$reporterId, $reportedId, $reason, $description]);

flash('success', 'Report submitted. Our safety team will review it shortly.');
redirect('../safety-centre.php');
