<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin/users.php');
require_admin();
require_csrf();

$pdo = get_db();
$targetUserId = (int)($_POST['user_id'] ?? 0);
$op = $_POST['op'] ?? '';

if ($op === 'suspend') {
    $pdo->prepare("UPDATE Users SET account_status = 'Suspended' WHERE user_id = ?")->execute([$targetUserId]);
    flash('success', 'Account suspended.');
} elseif ($op === 'activate') {
    $pdo->prepare("UPDATE Users SET account_status = 'Active' WHERE user_id = ?")->execute([$targetUserId]);
    flash('success', 'Account reactivated.');
}

redirect($_SERVER['HTTP_REFERER'] ?? '../admin/users.php');
