<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$tab = ($_GET['tab'] ?? 'upcoming') === 'completed' ? 'completed' : 'upcoming';

$statusFilter = $tab === 'upcoming' ? "j.status IN ('Scheduled','In Progress')" : "j.status = 'Completed'";
$stmt = $pdo->prepare(
    "SELECT j.journey_id, j.travel_date, j.departure_time, j.status, t.transport_name,
            r.start_location_id, sl.location_name AS start_name, r.destination_location_id, dl.location_name AS dest_name,
            (SELECT COUNT(*) FROM Journey_Participants WHERE journey_id = j.journey_id) AS participant_count,
            (SELECT GROUP_CONCAT(u2.full_name SEPARATOR ', ') FROM Journey_Participants jp2 JOIN Users u2 ON u2.user_id = jp2.user_id WHERE jp2.journey_id = j.journey_id AND jp2.user_id != ?) AS partner_names,
            EXISTS(SELECT 1 FROM Ratings WHERE journey_id = j.journey_id AND rated_by_user_id = ?) AS already_rated
     FROM Journeys j
     JOIN Journey_Participants jp ON jp.journey_id = j.journey_id AND jp.user_id = ?
     LEFT JOIN Routes r ON r.route_id = j.route_id
     LEFT JOIN Locations sl ON sl.location_id = r.start_location_id
     LEFT JOIN Locations dl ON dl.location_id = r.destination_location_id
     LEFT JOIN Transportation_Methods t ON t.transport_id = j.transport_id
     WHERE {$statusFilter}
     ORDER BY j.travel_date " . ($tab === 'upcoming' ? 'ASC' : 'DESC') . ", j.departure_time ASC"
);
$stmt->execute([$userId, $userId, $userId]);
$journeys = $stmt->fetchAll();

$pageTitle = 'My Journeys';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">Commuting</span><h1>My journeys</h1></div></div>
<div class="tabs">
  <a class="tab-link <?= $tab === 'upcoming' ? 'active' : '' ?>" href="?tab=upcoming">Upcoming</a>
  <a class="tab-link <?= $tab === 'completed' ? 'active' : '' ?>" href="?tab=completed">Completed</a>
</div>

<?php if (!$journeys): ?>
  <div class="card empty-state"><i class="fa-solid fa-van-shuttle" style="font-size:26px;color:var(--text-faint);"></i><h3>No <?= $tab ?> journeys</h3><p>Accepted partner requests turn into scheduled journeys automatically.</p></div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($journeys as $j): ?>
    <div class="card">
      <div class="flex-between">
        <div class="route-line-mini"><span class="dot"></span><span><?= e($j['start_name'] ?? '—') ?></span><span class="line"></span><span class="dot end"></span><span><?= e($j['dest_name'] ?? '—') ?></span></div>
        <span class="badge badge-<?= $j['status'] === 'Completed' ? 'success' : ($j['status'] === 'Cancelled' ? 'neutral' : 'info') ?>"><?= e($j['status']) ?></span>
      </div>
      <div class="flex gap-md text-secondary mt-sm" style="font-size:12.4px;flex-wrap:wrap;">
        <span><i class="fa-solid fa-calendar"></i> <?= format_date($j['travel_date']) ?></span>
        <span><i class="fa-solid fa-clock"></i> <?= format_time($j['departure_time']) ?></span>
        <span><i class="fa-solid fa-route"></i> <?= e($j['transport_name'] ?? '—') ?></span>
        <span><i class="fa-solid fa-user-group"></i> <?= (int)$j['participant_count'] ?></span>
      </div>
      <p class="text-faint mt-sm">With <?= e($j['partner_names'] ?: 'a partner') ?></p>
      <div class="flex gap-sm mt-md">
        <a href="journey-details.php?id=<?= (int)$j['journey_id'] ?>" class="btn btn-secondary btn-sm">View details</a>
        <?php if ($tab === 'completed' && !$j['already_rated']): ?>
          <a href="ratings.php?journey_id=<?= (int)$j['journey_id'] ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-star"></i> Rate journey</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
