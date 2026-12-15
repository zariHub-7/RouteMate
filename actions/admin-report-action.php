<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin/reports.php');
require_admin();
require_csrf();

$pdo = get_db();
$reportId = (int)($_POST['report_id'] ?? 0);
$newStatus = $_POST['new_status'] ?? '';
$adminUserId = (int)$_SESSION['user_id'];

if (!in_array($newStatus, ['Under Review', 'Resolved', 'Rejected'], true)) {
    flash('error', 'Invalid status.');
    redirect('../admin/reports.php');
}

$adminIdStmt = $pdo->prepare("SELECT admin_id FROM Administrator WHERE user_id = ?");
$adminIdStmt->execute([$adminUserId]);
$adminId = $adminIdStmt->fetchColumn();

$resolvedCols = in_array($newStatus, ['Resolved', 'Rejected'], true)
    ? ", resolved_by = ?, resolved_date = NOW()"
    : "";
$params = [$newStatus];
if ($resolvedCols) $params[] = $adminId;
$params[] = $reportId;

$pdo->prepare("UPDATE User_Reports SET report_status = ?{$resolvedCols} WHERE report_id = ?")->execute($params);

// Let the reporter know their report moved forward.
$reportRow = $pdo->prepare("SELECT reporter_id FROM User_Reports WHERE report_id = ?");
$reportRow->execute([$reportId]);
if ($reporterId = $reportRow->fetchColumn()) {
    notify((int)$reporterId, 'Report', 'Report update', "Your report status changed to: {$newStatus}");
}

flash('success', "Report marked {$newStatus}.");
redirect('../admin/reports.php');
