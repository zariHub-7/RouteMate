<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$journeyId = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$pdo = get_db();

// Ownership/membership check: only a participant of this journey may view it.
$memberCheck = $pdo->prepare("SELECT 1 FROM Journey_Participants WHERE journey_id = ? AND user_id = ?");
$memberCheck->execute([$journeyId, $userId]);
if (!$memberCheck->fetch()) {
    http_response_code(403);
    die('You are not part of this journey.');
}

$stmt = $pdo->prepare(
    "SELECT j.*, t.transport_name, sl.location_name AS start_name, dl.location_name AS dest_name, r.estimated_time, r.estimated_distance
     FROM Journeys j
     LEFT JOIN Transportation_Methods t ON t.transport_id = j.transport_id
     LEFT JOIN Routes r ON r.route_id = j.route_id
     LEFT JOIN Locations sl ON sl.location_id = r.start_location_id
     LEFT JOIN Locations dl ON dl.location_id = r.destination_location_id
     WHERE j.journey_id = ?"
);
$stmt->execute([$journeyId]);
$journey = $stmt->fetch();
if (!$journey) { http_response_code(404); die('Journey not found.'); }

$partStmt = $pdo->prepare(
    "SELECT jp.*, u.full_name, u.user_id AS uid, sv.verification_status
     FROM Journey_Participants jp
     JOIN Users u ON u.user_id = jp.user_id
     LEFT JOIN Student_Verifications sv ON sv.user_id = u.user_id
     WHERE jp.journey_id = ?"
);
$partStmt->execute([$journeyId]);
$participants = $partStmt->fetchAll();

$pageTitle = 'Journey Details';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header">
  <div><span class="eyebrow">My journeys</span><h1>Shared journey <span class="text-faint">#<?= $journeyId ?></span></h1></div>
  <span class="badge badge-info" style="font-size:12.5px;"><?= e($journey['status']) ?></span>
</div>

<div class="grid grid-3">
  <div class="card" style="grid-column:span 2;">
    <div class="card-title">Journey timeline</div>
    <div class="route-timeline mt-md">
      <div class="step <?= in_array($journey['status'], ['Scheduled','In Progress','Completed'], true) ? 'done' : '' ?>">
        <div class="step-title">Meeting point — <?= e($journey['start_name'] ?? 'TBD') ?></div>
        <div class="step-meta">Arrive a few minutes before departure</div>
      </div>
      <div class="step <?= in_array($journey['status'], ['In Progress','Completed'], true) ? 'done' : '' ?>">
        <div class="step-title">Departure — <?= format_time($journey['departure_time']) ?></div>
        <div class="step-meta"><?= e($journey['transport_name'] ?? '—') ?><?= $journey['estimated_time'] ? ' · ~' . e($journey['estimated_time']) : '' ?></div>
      </div>
      <div class="step <?= $journey['status'] === 'Completed' ? 'done' : '' ?>">
        <div class="step-title">Arrival — <?= e($journey['dest_name'] ?? 'TBD') ?></div>
        <div class="step-meta"><?= $journey['estimated_distance'] ? '~' . e($journey['estimated_distance']) . ' km estimated' : '' ?></div>
      </div>
    </div>
    <div class="divider"></div>
    <div class="flex gap-sm" style="flex-wrap:wrap;">
      <?php if ($journey['status'] === 'Scheduled'): ?>
        <form action="actions/journey-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="start"><input type="hidden" name="journey_id" value="<?= $journeyId ?>"><button class="btn btn-primary btn-sm">Start journey</button></form>
        <form action="actions/journey-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="cancel"><input type="hidden" name="journey_id" value="<?= $journeyId ?>"><button class="btn btn-danger-ghost btn-sm" data-confirm="All participants will be notified immediately." data-confirm-title="Cancel this journey?" data-confirm-label="Cancel journey" data-danger="true">Cancel journey</button></form>
        <form action="actions/journey-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="leave"><input type="hidden" name="journey_id" value="<?= $journeyId ?>"><button class="btn btn-ghost btn-sm">Leave journey</button></form>
      <?php elseif ($journey['status'] === 'In Progress'): ?>
        <form action="actions/journey-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="complete"><input type="hidden" name="journey_id" value="<?= $journeyId ?>"><button class="btn btn-primary btn-sm">Mark arrival &amp; complete</button></form>
      <?php elseif ($journey['status'] === 'Completed'): ?>
        <a href="ratings.php?journey_id=<?= $journeyId ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-star"></i> Rate your partner</a>
      <?php endif; ?>
    </div>
    <?php if (in_array($journey['status'], ['Scheduled', 'In Progress'], true)): ?>
    <div class="mt-md"><a href="emergency-contacts.php?alert=<?= $journeyId ?>" class="btn btn-danger btn-block"><i class="fa-solid fa-triangle-exclamation"></i> Emergency alert</a></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-title">Participants (<?= count($participants) ?>)</div>
    <?php foreach ($participants as $p): ?>
      <div class="flex gap-sm" style="padding:9px 0;border-bottom:1px solid var(--border);">
        <div class="avatar avatar-sm"><?= e(initials($p['full_name'])) ?></div>
        <div style="flex:1;"><div style="font-size:12.8px;font-weight:700;"><?= e($p['full_name']) ?> <?= (int)$p['uid'] === $userId ? '(You)' : '' ?></div><div class="text-faint"><?= $p['verification_status'] === 'Verified' ? 'Verified student' : 'Unverified' ?></div></div>
      </div>
    <?php endforeach; ?>
    <div class="divider"></div>
    <a href="messages.php" class="btn btn-secondary btn-sm btn-block"><i class="fa-solid fa-message"></i> Message the group</a>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
