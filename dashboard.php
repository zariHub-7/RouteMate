<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/functions/matching.php';

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$user = current_user();

// ---- Active commute requests -------------------------------------------------
$activeReqStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM Commute_Requests WHERE user_id = ? AND status = 'Active'");
$activeReqStmt->execute([$userId]);
$activeRequestCount = (int)$activeReqStmt->fetch()['c'];

// ---- Recommended matches (top 3 by score, across all of this user's requests) ----
$matchStmt = $pdo->prepare(
    "SELECT rm.match_id, rm.match_score,
            (CASE WHEN cr1.user_id = ? THEN cr2.request_id ELSE cr1.request_id END) AS other_request_id,
            (CASE WHEN cr1.user_id = ? THEN cr2.user_id ELSE cr1.user_id END) AS other_user_id
     FROM Route_Matches rm
     JOIN Commute_Requests cr1 ON cr1.request_id = rm.request_id_1
     JOIN Commute_Requests cr2 ON cr2.request_id = rm.request_id_2
     WHERE (cr1.user_id = ? OR cr2.user_id = ?) AND rm.match_status = 'Pending'
     ORDER BY rm.match_score DESC LIMIT 3"
);
$matchStmt->execute([$userId, $userId, $userId, $userId]);
$topMatches = [];
foreach ($matchStmt->fetchAll() as $row) {
    $u = $pdo->prepare(
        "SELECT u.full_name, un.short_name, sv.verification_status,
                dl.location_name AS drop_name, pl.location_name AS pickup_name,
                cr.departure_time
         FROM Users u
         LEFT JOIN Universities un ON un.university_id = u.university_id
         LEFT JOIN Student_Verifications sv ON sv.user_id = u.user_id
         JOIN Commute_Requests cr ON cr.request_id = ?
         LEFT JOIN Locations pl ON pl.location_id = cr.pickup_location_id
         LEFT JOIN Locations dl ON dl.location_id = cr.drop_location_id
         WHERE u.user_id = ?"
    );
    $u->execute([$row['other_request_id'], $row['other_user_id']]);
    $info = $u->fetch();
    if ($info) $topMatches[] = array_merge($row, $info);
}

// ---- Next scheduled journey ----------------------------------------------
$journeyStmt = $pdo->prepare(
    "SELECT j.journey_id, j.travel_date, j.departure_time, j.status,
            t.transport_name,
            (SELECT COUNT(*) FROM Journey_Participants WHERE journey_id = j.journey_id) AS participant_count
     FROM Journeys j
     JOIN Journey_Participants jp ON jp.journey_id = j.journey_id AND jp.user_id = ?
     LEFT JOIN Transportation_Methods t ON t.transport_id = j.transport_id
     WHERE j.status = 'Scheduled'
     ORDER BY j.travel_date ASC, j.departure_time ASC LIMIT 1"
);
$journeyStmt->execute([$userId]);
$nextJourney = $journeyStmt->fetch();

// ---- Recent notifications --------------------------------------------------
$notifStmt = $pdo->prepare("SELECT * FROM Notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 4");
$notifStmt->execute([$userId]);
$recentNotifs = $notifStmt->fetchAll();

// ---- Recent messages ---------------------------------------------------------
$msgStmt = $pdo->prepare(
    "SELECT m.message_text, m.sent_at, sender.full_name AS sender_name, sender.user_id AS sender_id
     FROM Messages m
     JOIN Conversations c ON c.conversation_id = m.conversation_id
     JOIN Journey_Participants jp ON jp.journey_id = c.journey_id AND jp.user_id = ?
     JOIN Users sender ON sender.user_id = m.sender_id
     ORDER BY m.sent_at DESC LIMIT 3"
);
$msgStmt->execute([$userId]);
$recentMessages = $msgStmt->fetchAll();

$notifIcons = ['Partner Request' => 'fa-user-group', 'Match' => 'fa-route', 'Message' => 'fa-message', 'Journey' => 'fa-van-shuttle', 'Emergency' => 'fa-triangle-exclamation', 'Report' => 'fa-flag'];

$pageTitle = 'Dashboard';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header">
  <div>
    <span class="eyebrow">Home</span>
    <h1>Welcome back, <?= e(explode(' ', $user['full_name'])[0]) ?></h1>
    <p>
      <?php if ($user['verification_status'] === 'Verified'): ?>
        <span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Verified student</span>
      <?php else: ?>
        <span class="badge badge-warning"><i class="fa-solid fa-clock"></i> Verification <?= e($user['verification_status'] ?? 'pending') ?></span>
      <?php endif; ?>
      · <?= e($user['university_name'] ?? '') ?>
    </p>
  </div>
  <a href="create-request.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> New commute request</a>
</div>

<div class="grid grid-4 mt-md">
  <div class="stat-card"><div class="value"><?= $activeRequestCount ?></div><div class="label">Active requests</div></div>
  <div class="stat-card"><div class="value"><?= count($topMatches) ?></div><div class="label">Top matches</div></div>
  <div class="stat-card"><div class="value"><?= $nextJourney ? 1 : 0 ?></div><div class="label">Upcoming journeys</div></div>
  <div class="stat-card"><div class="value"><?= average_rating($userId) ?? '—' ?></div><div class="label">Your rating</div></div>
</div>

<div class="grid grid-2 mt-md">
  <div class="card">
    <div class="flex-between"><div class="card-title">Recommended matches</div><a href="matches.php" style="font-size:12.4px;font-weight:600;">View all</a></div>
    <?php if (!$topMatches): ?>
      <div class="empty-state"><i class="fa-solid fa-route" style="font-size:26px;color:var(--text-faint);"></i><h3>No matches yet</h3><p>Create a commute request and RouteMate will find compatible students automatically.</p><a href="create-request.php" class="btn btn-primary btn-sm">Create request</a></div>
    <?php else: foreach ($topMatches as $m): ?>
      <div class="flex gap-md" style="padding:11px 0;border-bottom:1px solid var(--border);">
        <div class="avatar avatar-sm"><?= e(initials($m['full_name'])) ?></div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:13px;font-weight:700;"><?= e($m['full_name']) ?> <?php if ($m['verification_status'] === 'Verified'): ?><i class="fa-solid fa-shield-halved" style="color:var(--primary);font-size:11px;"></i><?php endif; ?></div>
          <div class="text-faint"><?= e($m['pickup_name'] ?? '') ?> → <?= e($m['drop_name'] ?? '') ?> · <?= format_time($m['departure_time']) ?></div>
        </div>
        <div style="font-family:monospace;font-weight:700;color:var(--primary);"><?= round($m['match_score']) ?>%</div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="card">
    <div class="flex-between"><div class="card-title">Upcoming journey</div><a href="journeys.php" style="font-size:12.4px;font-weight:600;">Details</a></div>
    <?php if (!$nextJourney): ?>
      <div class="empty-state"><i class="fa-solid fa-van-shuttle" style="font-size:26px;color:var(--text-faint);"></i><h3>No upcoming journeys</h3><p>Once a partner request is accepted, your shared journey will appear here.</p></div>
    <?php else: ?>
      <div class="flex gap-md text-secondary" style="font-size:12.6px;flex-wrap:wrap;">
        <span><i class="fa-solid fa-calendar"></i> <?= format_date($nextJourney['travel_date']) ?></span>
        <span><i class="fa-solid fa-clock"></i> <?= format_time($nextJourney['departure_time']) ?></span>
        <span><i class="fa-solid fa-route"></i> <?= e($nextJourney['transport_name'] ?? 'TBD') ?></span>
        <span><i class="fa-solid fa-user-group"></i> <?= (int)$nextJourney['participant_count'] ?> partners</span>
      </div>
      <a href="journey-details.php?id=<?= (int)$nextJourney['journey_id'] ?>" class="btn btn-secondary btn-sm mt-md">View journey</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-2 mt-md">
  <div class="card">
    <div class="flex-between"><div class="card-title">Recent messages</div><a href="messages.php" style="font-size:12.4px;font-weight:600;">Inbox</a></div>
    <?php if (!$recentMessages): ?>
      <div class="empty-state"><i class="fa-solid fa-message" style="font-size:24px;color:var(--text-faint);"></i><p>No messages yet.</p></div>
    <?php else: foreach ($recentMessages as $m): ?>
      <div class="flex gap-md" style="padding:9px 0;border-bottom:1px solid var(--border);">
        <div class="avatar avatar-sm"><?= e(initials($m['sender_name'])) ?></div>
        <div style="flex:1;min-width:0;"><div style="font-size:12.8px;font-weight:700;"><?= e($m['sender_name']) ?></div><div class="text-faint" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($m['message_text']) ?></div></div>
        <div class="text-faint"><?= time_ago($m['sent_at']) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="card">
    <div class="flex-between"><div class="card-title">Recent notifications</div><a href="notifications.php" style="font-size:12.4px;font-weight:600;">See all</a></div>
    <?php if (!$recentNotifs): ?>
      <div class="empty-state"><i class="fa-solid fa-bell" style="font-size:24px;color:var(--text-faint);"></i><p>Nothing new right now.</p></div>
    <?php else: foreach ($recentNotifs as $n): ?>
      <div class="flex gap-md" style="padding:9px 0;border-bottom:1px solid var(--border);">
        <div class="notif-icon"><i class="fa-solid <?= e($notifIcons[$n['notification_type']] ?? 'fa-bell') ?>"></i></div>
        <div><div style="font-size:12.6px;font-weight:600;"><?= e($n['title']) ?></div><div class="text-faint"><?= time_ago($n['created_at']) ?></div></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="alert alert-warning mt-md" style="margin-bottom:0;"><i class="fa-solid fa-shield-halved"></i> Always meet partners in public places and keep your live location shared with an emergency contact during a journey.</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
