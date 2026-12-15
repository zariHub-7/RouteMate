<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$targetId = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
if ($targetId === $userId) redirect('profile.php');

$pdo = get_db();
$stmt = $pdo->prepare(
    "SELECT u.user_id, u.full_name, u.created_at, un.university_name,
            p.department, p.bio, p.profile_picture, p.gender,
            sv.verification_status,
            t.transport_name
     FROM Users u
     LEFT JOIN Universities un ON un.university_id = u.university_id
     LEFT JOIN User_Profile p ON p.user_id = u.user_id
     LEFT JOIN Student_Verifications sv ON sv.user_id = u.user_id
     LEFT JOIN Transportation_Methods t ON t.transport_id = p.transport_id
     WHERE u.user_id = ? AND u.account_status = 'Active'"
);
$stmt->execute([$targetId]);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    die('This student could not be found.');
}

$isBlocked = $pdo->prepare("SELECT 1 FROM Blocked_Users WHERE blocker_id = ? AND blocked_id = ?");
$isBlocked->execute([$userId, $targetId]);
$isBlocked = (bool)$isBlocked->fetch();

$rating = average_rating($targetId);
$journeyCount = completed_journey_count($targetId);

$reviewStmt = $pdo->prepare(
    "SELECT rf.review_text, rf.created_at, u.full_name AS reviewer_name
     FROM Reviews_Feedbacks rf
     JOIN Users u ON u.user_id = rf.review_user_id
     WHERE rf.review_user_id_to = ? ORDER BY rf.created_at DESC LIMIT 5"
);
$reviewStmt->execute([$targetId]);
$reviews = $reviewStmt->fetchAll();

$pageTitle = $profile['full_name'];
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="grid grid-3">
  <div class="card" style="text-align:center;">
    <div class="avatar avatar-lg" style="margin:0 auto 12px;">
      <?php if ($profile['profile_picture']): ?><img src="<?= BASE_URL ?>/<?= e($profile['profile_picture']) ?>" alt=""><?php else: ?><?= e(initials($profile['full_name'])) ?><?php endif; ?>
    </div>
    <h3><?= e($profile['full_name']) ?></h3>
    <p class="text-faint"><?= e($profile['university_name']) ?><?= $profile['department'] ? ' · ' . e($profile['department']) : '' ?></p>
    <?php if ($profile['verification_status'] === 'Verified'): ?><span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Verified student</span><?php endif; ?>
    <div class="divider"></div>
    <div class="flex-between" style="text-align:center;">
      <div style="flex:1;"><div style="font-weight:700;font-size:18px;"><?= $rating ?? '—' ?></div><div class="text-faint">rating</div></div>
      <div style="flex:1;"><div style="font-weight:700;font-size:18px;"><?= $journeyCount ?></div><div class="text-faint">journeys</div></div>
    </div>
    <p class="text-faint mt-md">Member since <?= format_date($profile['created_at']) ?></p>
  </div>

  <div class="card span-2" style="grid-column:span 2;">
    <div class="card-title">About</div>
    <p class="text-secondary"><?= $profile['bio'] ? e($profile['bio']) : '<span class="text-faint">This student hasn\'t added a bio yet.</span>' ?></p>
    <div class="divider"></div>
    <div class="flex gap-lg" style="font-size:12.8px;">
      <div><div class="text-faint">Preferred transport</div><div style="font-weight:600;"><?= e($profile['transport_name'] ?? 'Not set') ?></div></div>
      <div><div class="text-faint">Completed journeys</div><div style="font-weight:600;"><?= $journeyCount ?></div></div>
    </div>
    <div class="divider"></div>
    <div class="card-title">Reviews</div>
    <?php if (!$reviews): ?><p class="text-faint">No reviews yet.</p><?php else: foreach ($reviews as $r): ?>
      <div style="padding:9px 0;border-bottom:1px solid var(--border);">
        <div class="flex-between"><strong style="font-size:12.8px;"><?= e($r['reviewer_name']) ?></strong><span class="text-faint"><?= time_ago($r['created_at']) ?></span></div>
        <p class="text-secondary" style="font-size:12.6px;margin-top:3px;"><?= e($r['review_text']) ?></p>
      </div>
    <?php endforeach; endif; ?>

    <div class="divider"></div>
    <div class="flex gap-sm">
      <?php if (!$isBlocked): ?>
      <form action="actions/block-user.php" method="POST">
        <?php csrf_field(); ?><input type="hidden" name="blocked_id" value="<?= $targetId ?>">
        <button type="submit" class="btn btn-danger-ghost btn-sm" data-confirm="They won't be able to message you, send requests, or appear in your matches again." data-confirm-title="Block <?= e($profile['full_name']) ?>?" data-confirm-label="Block user" data-danger="true"><i class="fa-solid fa-ban"></i> Block user</button>
      </form>
      <?php else: ?>
        <span class="badge badge-neutral">You have blocked this user</span>
      <?php endif; ?>
      <a href="report.php?user_id=<?= $targetId ?>" class="btn btn-ghost btn-sm"><i class="fa-solid fa-flag"></i> Report user</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
