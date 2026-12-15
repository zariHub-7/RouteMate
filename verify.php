<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$user = current_user();
$stmt = $pdo->prepare(
    "SELECT sv.*, u.university_name FROM Student_Verifications sv
     JOIN Universities u ON u.university_id = sv.university_id
     WHERE sv.user_id = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$verification = $stmt->fetch();

$pageTitle = 'Student Verification';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header">
  <div><span class="eyebrow">Step 2 of 2</span><h1>Verify your student status</h1><p>We only allow verified <?= e($user['university_name']) ?> students to be matched with commute partners.</p></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-title">Verification details</div>
    <form action="actions/verify-action.php" method="POST">
      <?php csrf_field(); ?>
      <div class="field">
        <label for="student_id">Student ID number</label>
        <input class="form-input" type="text" id="student_id" name="student_id" required maxlength="20"
               placeholder="e.g. 2021-1-60-045"
               value="<?= e(str_starts_with($verification['student_id'] ?? '', 'PENDING-') ? '' : ($verification['student_id'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="email">University email</label>
        <input class="form-input" type="email" id="email" name="email" required value="<?= e($verification['email'] ?? $user['email']) ?>">
      </div>
      <button type="submit" class="btn btn-primary btn-block">
        <?= $verification['verification_status'] === 'Rejected' ? 'Resubmit for review' : 'Submit for review' ?>
      </button>
    </form>
    <p class="hint mt-sm">Reviews are usually completed within 24 hours. You can browse RouteMate while you wait, but matching and messaging require verification.</p>
  </div>

  <div class="card">
    <div class="card-title">Verification status</div>
    <div class="route-timeline mt-md">
      <div class="step done">
        <div class="step-title">Documents submitted</div>
        <div class="step-meta"><?= $verification && !str_starts_with($verification['student_id'], 'PENDING-') ? format_date($verification['submitted_at'] ?? null) : 'Not yet submitted' ?></div>
      </div>
      <div class="step <?= $verification['verification_status'] === 'Verified' ? 'done' : '' ?>">
        <div class="step-title">Under review
          <?php $vs = $verification['verification_status'] ?? 'Pending'; ?>
          <span class="badge badge-<?= $vs === 'Verified' ? 'success' : ($vs === 'Rejected' ? 'danger' : 'warning') ?>" style="margin-left:6px;"><?= e($vs) ?></span>
        </div>
        <div class="step-meta">Our admin team checks your ID against your university</div>
      </div>
      <div class="step <?= $verification['verification_status'] === 'Verified' ? 'done' : '' ?>">
        <div class="step-title">Approved</div>
        <div class="step-meta">Unlocks matching, messaging and partner requests</div>
      </div>
    </div>
    <?php if ($verification['verification_status'] === 'Rejected' && !empty($verification['rejection_reason'])): ?>
      <div class="alert alert-error mt-md"><i class="fa-solid fa-circle-exclamation"></i> <strong>Rejected:</strong> <?= e($verification['rejection_reason']) ?></div>
    <?php endif; ?>
    <div class="divider"></div>
    <div class="alert alert-info" style="margin:0;"><i class="fa-solid fa-shield-halved"></i> Verification is what makes it safe for other students to trust and travel with you.</div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
