<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$userId = (int)$_SESSION['user_id'];
$rating = average_rating($userId);
$journeyCount = completed_journey_count($userId);

$pdo = get_db();
$transportStmt = $pdo->prepare("SELECT transport_name FROM Transportation_Methods WHERE transport_id = ?");
$transportStmt->execute([$user['transport_id']]);
$transportName = $transportStmt->fetchColumn();

$pageTitle = 'My Profile';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header">
  <div><span class="eyebrow">You</span><h1>Your profile</h1></div>
  <a href="edit-profile.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i> Edit profile</a>
</div>

<div class="mt-md" style="margin-bottom:16px;"><a href="safety-centre.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-shield-halved"></i> Safety Centre</a> <a href="emergency-contacts.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-address-book"></i> Emergency contacts</a></div>

<div class="grid grid-3">
  <div class="card" style="text-align:center;">
    <div class="avatar avatar-lg" style="margin:0 auto 12px;">
      <?php if ($user['profile_picture']): ?><img src="<?= BASE_URL ?>/<?= e($user['profile_picture']) ?>" alt=""><?php else: ?><?= e(initials($user['full_name'])) ?><?php endif; ?>
    </div>
    <h3><?= e($user['full_name']) ?></h3>
    <p class="text-faint"><?= e($user['university_name'] ?? '') ?><?= $user['department'] ? ' · ' . e($user['department']) : '' ?></p>
    <?php if ($user['verification_status'] === 'Verified'): ?>
      <span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Verified student</span>
    <?php else: ?>
      <span class="badge badge-warning">Verification <?= e($user['verification_status'] ?? 'pending') ?></span>
      <a href="verify.php" class="btn btn-ghost btn-sm" style="display:block;margin-top:6px;">Complete verification</a>
    <?php endif; ?>
    <div class="divider"></div>
    <div class="flex-between">
      <div style="flex:1;"><div style="font-weight:700;font-size:18px;"><?= $rating ?? '—' ?></div><div class="text-faint">rating</div></div>
      <div style="flex:1;"><div style="font-weight:700;font-size:18px;"><?= $journeyCount ?></div><div class="text-faint">journeys</div></div>
    </div>
    <p class="text-faint mt-md">Member since <?= format_date($user['created_at']) ?></p>
  </div>

  <div class="card" style="grid-column:span 2;">
    <div class="card-title">Profile information</div>
    <div class="grid grid-2 mt-sm">
      <div><div class="text-faint">Phone number</div><div style="font-weight:600;"><?= e($user['phone_number'] ?? 'Not set') ?></div></div>
      <div><div class="text-faint">Gender</div><div style="font-weight:600;"><?= e($user['gender'] ?? 'Not set') ?></div></div>
      <div><div class="text-faint">Department</div><div style="font-weight:600;"><?= e($user['department'] ?? 'Not set') ?></div></div>
      <div><div class="text-faint">Preferred transport</div><div style="font-weight:600;"><?= e($transportName ?? 'Not set') ?></div></div>
    </div>
    <div class="divider"></div>
    <div class="text-faint">Bio</div>
    <p><?= $user['bio'] ? e($user['bio']) : '<span class="text-faint">Add a short bio so other students know a bit about you.</span>' ?></p>
    <div class="divider"></div>
    <div class="text-faint">Safety preference notes</div>
    <p><?= $user['safety_preference'] ? e($user['safety_preference']) : '<span class="text-faint">Not set — see the Safety Centre.</span>' ?></p>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
