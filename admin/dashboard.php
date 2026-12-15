<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = get_db();
$stats = [
    'Total users' => $pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn(),
    'Verified students' => $pdo->query("SELECT COUNT(*) FROM Student_Verifications WHERE verification_status = 'Verified'")->fetchColumn(),
    'Pending verifications' => $pdo->query("SELECT COUNT(*) FROM Student_Verifications WHERE verification_status = 'Pending'")->fetchColumn(),
    'Active commute requests' => $pdo->query("SELECT COUNT(*) FROM Commute_Requests WHERE status = 'Active'")->fetchColumn(),
    'Route matches (pending)' => $pdo->query("SELECT COUNT(*) FROM Route_Matches WHERE match_status = 'Pending'")->fetchColumn(),
    'Scheduled journeys' => $pdo->query("SELECT COUNT(*) FROM Journeys WHERE status = 'Scheduled'")->fetchColumn(),
    'Open user reports' => $pdo->query("SELECT COUNT(*) FROM User_Reports WHERE report_status IN ('Pending','Under Review')")->fetchColumn(),
    'Platform feedback' => 0, // Reviews_Feedbacks is journey-specific in this schema; see README for the platform-feedback simplification.
];

$activity = $pdo->query(
    "SELECT 'Verification' AS kind, CONCAT(u.full_name, ' — ', sv.verification_status) AS text, sv.submitted_at AS ts
       FROM Student_Verifications sv JOIN Users u ON u.user_id = sv.user_id
     UNION ALL
     SELECT 'Report', CONCAT('Report filed against ', u2.full_name), ur.reported_date
       FROM User_Reports ur JOIN Users u2 ON u2.user_id = ur.reported_user_id
     ORDER BY ts DESC LIMIT 8"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
$extraCss = ['dashboard'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/includes/admin-nav.php';
?>
<div class="page-header"><div><span class="eyebrow">Administration</span><h1>Administrator dashboard</h1><p>Platform-wide activity, pulled live from MySQL.</p></div></div>

<div class="grid grid-4">
  <?php foreach ($stats as $label => $value): ?>
    <div class="stat-card"><div class="value"><?= (int)$value ?></div><div class="label"><?= e($label) ?></div></div>
  <?php endforeach; ?>
</div>

<div class="grid grid-2 mt-md">
  <div class="card">
    <div class="card-title">Quick actions</div>
    <div class="flex gap-sm" style="flex-direction:column;align-items:stretch;">
      <a href="verifications.php" class="btn btn-secondary"><i class="fa-solid fa-shield-halved"></i> Review student verifications</a>
      <a href="reports.php" class="btn btn-secondary"><i class="fa-solid fa-flag"></i> Review user reports</a>
      <a href="users.php" class="btn btn-secondary"><i class="fa-solid fa-users"></i> Manage users</a>
    </div>
  </div>
  <div class="card">
    <div class="card-title">Recent activity</div>
    <div class="route-timeline mt-md">
      <?php foreach ($activity as $i => $a): ?>
        <div class="step <?= $i === 0 ? 'done' : '' ?>"><div class="step-title"><?= e($a['text']) ?></div><div class="step-meta"><?= $a['ts'] ? time_ago($a['ts']) : '' ?></div></div>
      <?php endforeach; ?>
      <?php if (!$activity): ?><p class="text-faint">No activity yet.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
