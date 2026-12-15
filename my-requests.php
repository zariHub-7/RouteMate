<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];
$status = $_GET['status'] ?? 'Active';
$validStatuses = ['Active', 'Matched', 'Cancelled', 'Completed'];
if (!in_array($status, $validStatuses, true)) $status = 'Active';

$stmt = $pdo->prepare(
    "SELECT cr.*, pl.location_name AS pickup_name, dl.location_name AS drop_name, t.transport_name,
            (SELECT COUNT(*) FROM Route_Matches rm WHERE (rm.request_id_1 = cr.request_id OR rm.request_id_2 = cr.request_id) AND rm.match_status = 'Pending') AS match_count
     FROM Commute_Requests cr
     LEFT JOIN Locations pl ON pl.location_id = cr.pickup_location_id
     LEFT JOIN Locations dl ON dl.location_id = cr.drop_location_id
     LEFT JOIN Transportation_Methods t ON t.transport_id = cr.transport_id
     WHERE cr.user_id = ? AND cr.status = ?
     ORDER BY cr.travel_date DESC, cr.departure_time DESC"
);
$stmt->execute([$userId, $status]);
$requests = $stmt->fetchAll();

$counts = [];
$countStmt = $pdo->prepare("SELECT status, COUNT(*) AS c FROM Commute_Requests WHERE user_id = ? GROUP BY status");
$countStmt->execute([$userId]);
foreach ($countStmt->fetchAll() as $row) $counts[$row['status']] = (int)$row['c'];

$pageTitle = 'My Requests';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header">
  <div><span class="eyebrow">Commute requests</span><h1>My commute requests</h1></div>
  <a href="create-request.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New request</a>
</div>

<div class="tabs">
  <?php foreach ($validStatuses as $s): ?>
    <a class="tab-link <?= $status === $s ? 'active' : '' ?>" href="?status=<?= e($s) ?>"><?= e($s) ?> (<?= $counts[$s] ?? 0 ?>)</a>
  <?php endforeach; ?>
</div>

<?php if (!$requests): ?>
  <div class="card empty-state">
    <i class="fa-solid fa-route" style="font-size:28px;color:var(--text-faint);"></i>
    <h3>No <?= strtolower(e($status)) ?> requests</h3>
    <p>Your <?= strtolower(e($status)) ?> commute requests will show up here.</p>
    <a href="create-request.php" class="btn btn-primary btn-sm">Create a request</a>
  </div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($requests as $r): ?>
    <div class="card">
      <div class="flex-between">
        <div class="route-line-mini"><span class="dot"></span><span><?= e($r['pickup_name']) ?></span><span class="line"></span><span class="dot end"></span><span><?= e($r['drop_name']) ?></span></div>
        <span class="badge badge-<?= $r['status'] === 'Active' ? 'success' : ($r['status'] === 'Cancelled' ? 'neutral' : 'info') ?>"><?= e($r['status']) ?></span>
      </div>
      <div class="flex gap-md text-secondary mt-sm" style="font-size:12.4px;flex-wrap:wrap;">
        <span><i class="fa-solid fa-calendar"></i> <?= format_date($r['travel_date']) ?></span>
        <span><i class="fa-solid fa-clock"></i> <?= format_time($r['departure_time']) ?></span>
        <span><i class="fa-solid fa-route"></i> <?= e($r['transport_name']) ?></span>
        <span><i class="fa-solid fa-user-group"></i> <?= (int)$r['available_seats'] ?> seats</span>
      </div>
      <?php if ($r['notes']): ?><p class="text-faint mt-sm">"<?= e($r['notes']) ?>"</p><?php endif; ?>
      <div class="divider"></div>
      <div class="flex-between">
        <span class="text-secondary" style="font-size:12.6px;"><strong style="color:var(--primary);"><?= (int)$r['match_count'] ?></strong> matches found</span>
        <div class="flex gap-sm">
          <a href="matches.php?request_id=<?= (int)$r['request_id'] ?>" class="btn btn-secondary btn-sm">View matches</a>
          <?php if ($r['status'] === 'Active'): ?>
          <form action="actions/cancel-request.php" method="POST" style="display:inline;">
            <?php csrf_field(); ?>
            <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
            <button type="submit" class="btn btn-danger-ghost btn-sm" data-confirm="Partners already matched will be notified that this request is no longer active." data-confirm-title="Cancel this request?" data-confirm-label="Cancel request" data-danger="true">Cancel</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
