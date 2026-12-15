<?php
/**
 * actions/verify-action.php
 * Updates the caller's own Student_Verifications row (never anyone
 * else's — user_id is UNIQUE on that table and we always filter by
 * the session's user_id). Resets status to 'Pending' so an admin
 * reviews it again, including on resubmission after a rejection.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../verify.php');
require_csrf();

$studentId = trim($_POST['student_id'] ?? '');
$email = trim(strtolower($_POST['email'] ?? ''));
$userId = (int)$_SESSION['user_id'];

if ($studentId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Please provide a valid student ID and email.');
    redirect('../verify.php');
}

$pdo = get_db();

// A student_id must be globally unique (schema constraint) — check
// ourselves first so we can show a friendly message instead of a raw
// SQL duplicate-key error.
$dupe = $pdo->prepare("SELECT user_id FROM Student_Verifications WHERE student_id = ? AND user_id != ?");
$dupe->execute([$studentId, $userId]);
if ($dupe->fetch()) {
    flash('error', 'That student ID is already registered to another account.');
    redirect('../verify.php');
}

$idCardPath = null;

$sql = "UPDATE Student_Verifications
        SET student_id = ?, email = ?, verification_status = 'Pending',
            rejection_reason = NULL, submitted_at = NOW()
        WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$studentId, $email, $userId]);

flash('success', 'Verification submitted. We\'ll review it shortly.');
redirect('../verify.php');
