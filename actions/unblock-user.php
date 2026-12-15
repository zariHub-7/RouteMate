<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../safety-centre.php');
require_login();
require_csrf();

$blockerId = (int)$_SESSION['user_id'];
$blockId = (int)($_POST['block_id'] ?? 0);

$pdo = get_db();
$pdo->prepare("DELETE FROM Blocked_Users WHERE block_id = ? AND blocker_id = ?")->execute([$blockId, $blockerId]);

flash('success', 'User unblocked.');
redirect('../safety-centre.php');
