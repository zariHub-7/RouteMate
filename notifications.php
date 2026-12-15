<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM Notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$notifIcons = ['Partner Request' => 'fa-user-group', 'Match' => 'fa-route', 'Message' => 'fa-message', 'Journey' => 'fa-van-shuttle', 'Emergency' => 'fa-triangle-exclamation', 'Report' => 'fa-flag'];

$pageTitle = 'Notifications';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<div class="page-header">
  <div><span class="eyebrow">Connect</span><h1>Notifications</h1></div>
  <form action="actions/notification-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="mark_all_read"><button class="btn btn-secondary btn-sm"><i class="fa-solid fa-check-double"></i> Mark all read</button></form>
</div>

<?php if (!$notifications): ?>
  <div class="card empty-state"><i class="fa-solid fa-bell" style="font-size:26px;color:var(--text-faint);"></i><h3>You're all caught up</h3><p>New matches, requests, messages and journey updates will show up here.</p></div>
<?php else: ?>
  <div class="card" style="padding:8px;">
    <?php foreach ($notifications as $n): ?>
      <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
        <div class="notif-icon"><i class="fa-solid <?= e($notifIcons[$n['notification_type']] ?? 'fa-bell') ?>"></i></div>
        <div style="flex:1;">
          <div style="font-size:13px;font-weight:700;"><?= e($n['title']) ?></div>
          <div class="text-secondary" style="font-size:12.3px;"><?= e($n['message']) ?></div>
          <div class="text-faint mt-sm"><?= time_ago($n['created_at']) ?></div>
        </div>
        <?php if (!$n['is_read']): ?>
        <form action="actions/notification-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="mark_read"><input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>"><button class="btn btn-ghost btn-sm" title="Mark read"><i class="fa-solid fa-check"></i></button></form>
        <?php endif; ?>
        <form action="actions/notification-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="delete"><input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>"><button class="btn btn-ghost btn-sm" title="Delete"><i class="fa-solid fa-xmark"></i></button></form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
