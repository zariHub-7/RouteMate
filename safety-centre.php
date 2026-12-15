<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare(
    "SELECT bu.block_id, bu.reason, bu.blocked_at, u.full_name
     FROM Blocked_Users bu JOIN Users u ON u.user_id = bu.blocked_id
     WHERE bu.blocker_id = ? ORDER BY bu.blocked_at DESC"
);
$stmt->execute([$userId]);
$blocked = $stmt->fetchAll();

$reportStmt = $pdo->prepare(
    "SELECT ur.*, u.full_name AS reported_name FROM User_Reports ur JOIN Users u ON u.user_id = ur.reported_user_id
     WHERE ur.reporter_id = ? ORDER BY ur.reported_date DESC LIMIT 5"
);
$reportStmt->execute([$userId]);
$myReports = $reportStmt->fetchAll();

$pageTitle = 'Safety Centre';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">You</span><h1>Safety Centre</h1><p>Everything that keeps your commute safe, in one place.</p></div></div>

<div class="grid grid-3 mt-md">
  <a href="emergency-contacts.php" class="card" style="text-decoration:none;color:inherit;"><i class="fa-solid fa-address-book" style="color:var(--primary);font-size:18px;"></i><h3 style="font-size:14.5px;margin-top:8px;">Emergency contacts</h3><p class="text-faint">Manage who gets alerted in an emergency.</p></a>
  <a href="report.php" class="card" style="text-decoration:none;color:inherit;"><i class="fa-solid fa-flag" style="color:var(--primary);font-size:18px;"></i><h3 style="font-size:14.5px;margin-top:8px;">Report a user</h3><p class="text-faint">Flag harassment, fraud or unsafe behaviour.</p></a>
  <a href="edit-profile.php" class="card" style="text-decoration:none;color:inherit;"><i class="fa-solid fa-sliders" style="color:var(--primary);font-size:18px;"></i><h3 style="font-size:14.5px;margin-top:8px;">Safety preferences</h3><p class="text-faint">Update your notes and preferred transport.</p></a>
</div>

<div class="grid grid-2 mt-md">
  <div class="card">
    <div class="card-title">Blocked users</div>
    <?php if (!$blocked): ?><p class="text-faint">You haven't blocked anyone.</p><?php else: foreach ($blocked as $b): ?>
      <div class="flex-between" style="padding:10px 0;border-bottom:1px solid var(--border);">
        <div><div style="font-weight:700;font-size:12.8px;"><?= e($b['full_name']) ?></div><div class="text-faint">Blocked <?= format_date($b['blocked_at']) ?><?= $b['reason'] ? ' · ' . e($b['reason']) : '' ?></div></div>
        <form action="actions/unblock-user.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="block_id" value="<?= (int)$b['block_id'] ?>"><button class="btn btn-secondary btn-sm">Unblock</button></form>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <div class="card">
    <div class="card-title">Your recent reports</div>
    <?php if (!$myReports): ?><p class="text-faint">You haven't submitted any reports.</p><?php else: foreach ($myReports as $r): ?>
      <div style="padding:10px 0;border-bottom:1px solid var(--border);">
        <div class="flex-between"><strong style="font-size:12.8px;"><?= e($r['reported_name']) ?></strong><span class="badge badge-<?= $r['report_status'] === 'Resolved' ? 'success' : ($r['report_status'] === 'Rejected' ? 'neutral' : 'warning') ?>"><?= e($r['report_status']) ?></span></div>
        <div class="text-faint"><?= e($r['report_reason']) ?> · <?= time_ago($r['reported_date']) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="grid grid-2 mt-md">
  <?php $guidelines = [['fa-user-group', 'Meet in public', 'Always meet new partners at well-lit, public meeting points.'], ['fa-location-dot', 'Share your journey', 'Turn on live-location sharing with an emergency contact before you start.'], ['fa-shield-halved', 'Trust your instincts', 'If something feels off, leave the journey and use the emergency button.'], ['fa-id-card', 'Verify before you go', "Check your partner's verification badge and rating first."]]; ?>
  <?php foreach ($guidelines as $g): ?>
    <div class="card"><i class="fa-solid <?= e($g[0]) ?>" style="color:var(--primary);font-size:16px;"></i><h3 style="font-size:14px;margin-top:8px;"><?= e($g[1]) ?></h3><p class="text-faint"><?= e($g[2]) ?></p></div>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
