<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../notifications.php');
require_login();
require_csrf();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$op = $_POST['op'] ?? '';

switch ($op) {
    case 'mark_read':
        $id = (int)($_POST['notification_id'] ?? 0);
        $pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?")->execute([$id, $userId]);
        break;
    case 'mark_all_read':
        $pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);
        break;
    case 'delete':
        $id = (int)($_POST['notification_id'] ?? 0);
        $pdo->prepare("DELETE FROM Notifications WHERE notification_id = ? AND user_id = ?")->execute([$id, $userId]);
        break;
}

redirect('../notifications.php');
