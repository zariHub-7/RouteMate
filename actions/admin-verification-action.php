<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin/verifications.php');
require_admin();
require_csrf();

$pdo = get_db();
$verificationId = (int)($_POST['verification_id'] ?? 0);
$op = $_POST['op'] ?? '';

$stmt = $pdo->prepare("SELECT user_id FROM Student_Verifications WHERE verification_id = ?");
$stmt->execute([$verificationId]);
$row = $stmt->fetch();
if (!$row) { flash('error', 'Verification record not found.'); redirect('../admin/verifications.php'); }

if ($op === 'approve') {
    $pdo->prepare("UPDATE Student_Verifications SET verification_status = 'Verified', verified_at = NOW(), rejection_reason = NULL WHERE verification_id = ?")
        ->execute([$verificationId]);
    notify((int)$row['user_id'], 'Match', 'Verification approved', 'Your student verification has been approved. You can now be matched with partners.');
    flash('success', 'Student approved.');
} elseif ($op === 'reject') {
    $reason = trim($_POST['rejection_reason'] ?? 'Documents could not be verified.');
    $pdo->prepare("UPDATE Student_Verifications SET verification_status = 'Rejected', rejection_reason = ? WHERE verification_id = ?")
        ->execute([$reason, $verificationId]);
    notify((int)$row['user_id'], 'Match', 'Verification rejected', "Your verification was rejected: {$reason}");
    flash('info', 'Verification rejected.');
}

redirect('../admin/verifications.php');
