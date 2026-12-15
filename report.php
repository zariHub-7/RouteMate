<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$reportedId = (int)($_GET['user_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$pdo = get_db();

$target = null;
if ($reportedId && $reportedId !== $userId) {
    $stmt = $pdo->prepare("SELECT user_id, full_name FROM Users WHERE user_id = ?");
    $stmt->execute([$reportedId]);
    $target = $stmt->fetch();
}

$reasons = ['Harassment', 'Fake identity', 'Unsafe behaviour', 'Inappropriate messages', 'Fraud', 'Repeated cancellation', 'Discrimination', 'Other'];

$pageTitle = 'Report a User';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">Safety</span><h1>Report a user</h1><p>Reports are reviewed by our safety team, usually within 24 hours.</p></div></div>

<div class="grid grid-2">
  <div class="card">
    <form action="actions/report-user.php" method="POST">
      <?php csrf_field(); ?>
      <div class="field">
        <label for="reported_user_id">Reported user</label>
        <?php if ($target): ?>
          <input class="form-input" type="text" value="<?= e($target['full_name']) ?>" disabled>
          <input type="hidden" name="reported_user_id" value="<?= (int)$target['user_id'] ?>">
        <?php else: ?>
          <input class="form-input" type="number" name="reported_user_id" required placeholder="User ID">
          <p class="hint">Enter the numeric user ID from their profile URL.</p>
        <?php endif; ?>
      </div>
      <div class="field">
        <label for="report_reason">Report category</label>
        <select class="form-input" name="report_reason" id="report_reason" required>
          <?php foreach ($reasons as $r): ?><option value="<?= e($r) ?>"><?= e($r) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="report_description">Description</label><textarea class="form-input" name="report_description" id="report_description" required maxlength="1000" placeholder="Tell us what happened, with as much detail as you're comfortable sharing."></textarea></div>
      <button type="submit" class="btn btn-danger"><i class="fa-solid fa-flag"></i> Submit report</button>
    </form>
  </div>
  <div class="alert alert-info" style="align-self:flex-start;"><i class="fa-solid fa-shield-halved"></i> Reporting unsafe behaviour helps keep RouteMate safe for every student. We take every report seriously.</div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
