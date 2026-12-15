<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = get_db();
$statusFilter = $_GET['status'] ?? 'Pending';
$valid = ['Pending', 'Under Review', 'Resolved', 'Rejected'];
if (!in_array($statusFilter, $valid, true)) $statusFilter = 'Pending';

$stmt = $pdo->prepare(
    "SELECT ur.*, rep.full_name AS reporter_name, tgt.full_name AS reported_name
     FROM User_Reports ur
     JOIN Users rep ON rep.user_id = ur.reporter_id
     JOIN Users tgt ON tgt.user_id = ur.reported_user_id
     WHERE ur.report_status = ?
     ORDER BY ur.reported_date DESC"
);
$stmt->execute([$statusFilter]);
$reports = $stmt->fetchAll();

$counts = [];
foreach ($valid as $s) {
    $c = $pdo->prepare("SELECT COUNT(*) FROM User_Reports WHERE report_status = ?");
    $c->execute([$s]);
    $counts[$s] = (int)$c->fetchColumn();
}

$pageTitle = 'Report Management';
$extraCss = ['dashboard'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/includes/admin-nav.php';
?>
<div class="page-header"><div><span class="eyebrow">Administration</span><h1>Report management</h1><p>Investigate and resolve reports filed by students.</p></div></div>

<div class="tabs">
  <?php foreach ($valid as $s): ?><a class="tab-link <?= $statusFilter === $s ? 'active' : '' ?>" href="?status=<?= urlencode($s) ?>"><?= $s ?> (<?= $counts[$s] ?>)</a><?php endforeach; ?>
</div>

<?php if (!$reports): ?>
  <div class="card empty-state"><h3>Nothing here</h3><p>No reports with status "<?= e($statusFilter) ?>".</p></div>
<?php else: ?>
<div class="grid grid-2">
  <?php foreach ($reports as $r): ?>
  <div class="card">
    <div class="flex-between">
      <div><strong><?= e($r['reported_name']) ?></strong><div class="text-faint">Reported by <?= e($r['reporter_name']) ?></div></div>
      <span class="badge badge-<?= $r['report_status'] === 'Resolved' ? 'success' : ($r['report_status'] === 'Rejected' ? 'neutral' : 'warning') ?>"><?= e($r['report_status']) ?></span>
    </div>
    <div class="divider"></div>
    <div class="badge badge-danger" style="margin-bottom:8px;"><?= e($r['report_reason']) ?></div>
    <p class="text-secondary" style="font-size:12.8px;"><?= e($r['report_description']) ?></p>
    <div class="text-faint mt-sm"><?= time_ago($r['reported_date']) ?></div>
    <div class="divider"></div>
    <form action="../actions/admin-report-action.php" method="POST" class="flex gap-sm" style="flex-wrap:wrap;">
      <?php csrf_field(); ?>
      <input type="hidden" name="report_id" value="<?= (int)$r['report_id'] ?>">
      <?php if ($statusFilter === 'Pending'): ?>
        <button name="new_status" value="Under Review" class="btn btn-secondary btn-sm">Mark under review</button>
      <?php endif; ?>
      <?php if (in_array($statusFilter, ['Pending', 'Under Review'], true)): ?>
        <button name="new_status" value="Resolved" class="btn btn-primary btn-sm">Resolve</button>
        <button name="new_status" value="Rejected" class="btn btn-danger-ghost btn-sm">Dismiss</button>
      <?php endif; ?>
    </form>
    <form action="../actions/admin-users-action.php" method="POST" class="mt-sm">
      <?php csrf_field(); ?>
      <input type="hidden" name="op" value="suspend"><input type="hidden" name="user_id" value="<?= (int)$r['reported_user_id'] ?>">
      <button class="btn btn-ghost btn-sm" style="color:var(--danger);" data-confirm="This immediately prevents them from logging in." data-confirm-title="Suspend <?= e($r['reported_name']) ?>?" data-confirm-label="Suspend account" data-danger="true"><i class="fa-solid fa-user-slash"></i> Suspend account</button>
    </form>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
