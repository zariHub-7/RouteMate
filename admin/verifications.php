<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = get_db();
$statusFilter = $_GET['status'] ?? 'Pending';
if (!in_array($statusFilter, ['Pending', 'Verified', 'Rejected'], true)) $statusFilter = 'Pending';

$stmt = $pdo->prepare(
    "SELECT sv.*, u.full_name, u.email AS account_email, un.university_name
     FROM Student_Verifications sv
     JOIN Users u ON u.user_id = sv.user_id
     JOIN Universities un ON un.university_id = sv.university_id
     WHERE sv.verification_status = ?
     ORDER BY sv.submitted_at DESC"
);
$stmt->execute([$statusFilter]);
$verifications = $stmt->fetchAll();

$counts = [];
foreach (['Pending', 'Verified', 'Rejected'] as $s) {
    $c = $pdo->prepare("SELECT COUNT(*) FROM Student_Verifications WHERE verification_status = ?");
    $c->execute([$s]);
    $counts[$s] = (int)$c->fetchColumn();
}

$pageTitle = 'Verification Management';
$extraCss = ['dashboard'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/includes/admin-nav.php';
?>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<div class="page-header"><div><span class="eyebrow">Administration</span><h1>Verification management</h1><p>Review submitted student ID documents.</p></div></div>

<div class="tabs">
  <?php foreach (['Pending', 'Verified', 'Rejected'] as $s): ?>
    <a class="tab-link <?= $statusFilter === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= $s ?> (<?= $counts[$s] ?>)</a>
  <?php endforeach; ?>
</div>

<?php if (!$verifications): ?>
  <div class="card empty-state"><h3>Nothing to review</h3><p>No <?= strtolower($statusFilter) ?> verifications right now.</p></div>
<?php else: ?>
<div class="card" style="padding:0;">
  <div class="table-wrap"><table>
    <thead><tr><th>Student</th><th>University</th><th>Student ID</th><th>Email</th><th>Submitted</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($verifications as $v): ?>
      <tr>
        <td class="flex gap-sm"><div class="avatar avatar-sm"><?= e(initials($v['full_name'])) ?></div><?= e($v['full_name']) ?></td>
        <td><?= e($v['university_name']) ?></td>
        <td style="font-family:monospace;font-size:12px;"><?= e($v['student_id']) ?></td>
        <td><?= e($v['email']) ?></td>
        <td><?= time_ago($v['submitted_at']) ?></td>
        <td>
          <div class="flex gap-sm">
            <?php if ($statusFilter === 'Pending'): ?>
            <form action="../actions/admin-verification-action.php" method="POST"><?php csrf_field(); ?><input type="hidden" name="op" value="approve"><input type="hidden" name="verification_id" value="<?= (int)$v['verification_id'] ?>"><button class="btn btn-primary btn-sm">Approve</button></form>
            <form action="../actions/admin-verification-action.php" method="POST" onsubmit="return promptRejectReason(this)"><?php csrf_field(); ?><input type="hidden" name="op" value="reject"><input type="hidden" name="verification_id" value="<?= (int)$v['verification_id'] ?>"><input type="hidden" name="rejection_reason" class="reject-reason-field"><button type="submit" class="btn btn-danger-ghost btn-sm">Reject</button></form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>
<script>
function promptRejectReason(form) {
  const reason = window.prompt('Rejection reason (shown to the student):', 'Student ID photo unclear — please resubmit a clearer image.');
  if (!reason) return false;
  form.querySelector('.reject-reason-field').value = reason;
  return true;
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
