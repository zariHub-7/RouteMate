<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = get_db();
$userId = (int)$_SESSION['user_id'];

$requestIdFilter = (int)($_GET['request_id'] ?? 0);
$minScore = (int)($_GET['min_score'] ?? 0);
$transportFilter = (int)($_GET['transport'] ?? 0);
$genderFilter = $_GET['gender'] ?? '';
$verifiedOnly = isset($_GET['verified']) && $_GET['verified'] === '1';
$minRatingFilter = (float)($_GET['min_rating'] ?? 0);
$sort = $_GET['sort'] ?? 'score';

$transports = $pdo->query("SELECT transport_id, transport_name FROM Transportation_Methods WHERE status='Active' ORDER BY transport_name")->fetchAll();

// Base query: every Pending match that touches one of the current
// user's own Active requests, joined out to the *other* side's
// user/profile/verification/rating info.
$sql = "SELECT rm.match_id, rm.match_score,
          my_cr.request_id AS my_request_id,
          ou.user_id AS other_user_id, ou.full_name, un.short_name AS university,
          sv.verification_status,
          up.gender,
          opl.location_name AS pickup_name, odl.location_name AS drop_name,
          ocr.departure_time, ocr.travel_date, ot.transport_name, ot.transport_id
        FROM Route_Matches rm
        JOIN Commute_Requests my_cr ON my_cr.request_id IN (rm.request_id_1, rm.request_id_2) AND my_cr.user_id = ?
        JOIN Commute_Requests ocr ON ocr.request_id IN (rm.request_id_1, rm.request_id_2) AND ocr.request_id != my_cr.request_id
        JOIN Users ou ON ou.user_id = ocr.user_id
        LEFT JOIN Universities un ON un.university_id = ou.university_id
        LEFT JOIN Student_Verifications sv ON sv.user_id = ou.user_id
        LEFT JOIN User_Profile up ON up.user_id = ou.user_id
        LEFT JOIN Locations opl ON opl.location_id = ocr.pickup_location_id
        LEFT JOIN Locations odl ON odl.location_id = ocr.drop_location_id
        LEFT JOIN Transportation_Methods ot ON ot.transport_id = ocr.transport_id
        WHERE rm.match_status = 'Pending'";
$params = [$userId];

if ($requestIdFilter) { $sql .= " AND my_cr.request_id = ?"; $params[] = $requestIdFilter; }
if ($minScore > 0) { $sql .= " AND rm.match_score >= ?"; $params[] = $minScore; }
if ($transportFilter) { $sql .= " AND ot.transport_id = ?"; $params[] = $transportFilter; }
if ($genderFilter) { $sql .= " AND up.gender = ?"; $params[] = $genderFilter; }
if ($verifiedOnly) { $sql .= " AND sv.verification_status = 'Verified'"; }
if ($minRatingFilter > 0) { $sql .= " HAVING (SELECT AVG(rating_score) FROM Ratings WHERE rated_user_id = ou.user_id) >= ?"; $params[] = $minRatingFilter; }

$sql .= $sort === 'time' ? " ORDER BY ocr.departure_time ASC" : " ORDER BY rm.match_score DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$matches = $stmt->fetchAll();

$myRequests = $pdo->prepare("SELECT request_id, pickup_location_id, drop_location_id FROM Commute_Requests WHERE user_id = ? AND status = 'Active'");
$myRequests->execute([$userId]);
$myRequests = $myRequests->fetchAll();

$pageTitle = 'Route Matches';
$extraCss = ['dashboard'];
$extraJs = ['matches'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<div class="page-header">
  <div><span class="eyebrow">Find a partner</span><h1>Route matches</h1><p>Verified students whose commute lines up with yours, ranked by our matching algorithm.</p></div>
</div>

<?php if (!$myRequests): ?>
  <div class="card empty-state"><i class="fa-solid fa-route" style="font-size:26px;color:var(--text-faint);"></i><h3>Create a commute request first</h3><p>We match you against other students' requests — post yours to see who's compatible.</p><a href="create-request.php" class="btn btn-primary btn-sm">Create request</a></div>
<?php else: ?>

<form id="match-filters" method="GET" class="card" style="margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
  <?php if ($requestIdFilter): ?><input type="hidden" name="request_id" value="<?= $requestIdFilter ?>"><?php endif; ?>
  <select name="min_score" class="form-input" style="width:auto;">
    <option value="0" <?= $minScore === 0 ? 'selected' : '' ?>>Any match score</option>
    <option value="50" <?= $minScore === 50 ? 'selected' : '' ?>>50%+</option>
    <option value="70" <?= $minScore === 70 ? 'selected' : '' ?>>70%+</option>
    <option value="85" <?= $minScore === 85 ? 'selected' : '' ?>>85%+</option>
  </select>
  <select name="transport" class="form-input" style="width:auto;">
    <option value="0">Any transport</option>
    <?php foreach ($transports as $t): ?><option value="<?= (int)$t['transport_id'] ?>" <?= $transportFilter === (int)$t['transport_id'] ? 'selected' : '' ?>><?= e($t['transport_name']) ?></option><?php endforeach; ?>
  </select>
  <select name="gender" class="form-input" style="width:auto;">
    <option value="">Any gender</option>
    <option value="Male" <?= $genderFilter === 'Male' ? 'selected' : '' ?>>Male</option>
    <option value="Female" <?= $genderFilter === 'Female' ? 'selected' : '' ?>>Female</option>
  </select>
  <select name="min_rating" class="form-input" style="width:auto;">
    <option value="0">Any rating</option>
    <option value="4" <?= $minRatingFilter == 4 ? 'selected' : '' ?>>4.0+</option>
    <option value="4.5" <?= $minRatingFilter == 4.5 ? 'selected' : '' ?>>4.5+</option>
  </select>
  <label class="checkline" style="margin:0;"><input type="checkbox" name="verified" value="1" onchange="this.form.submit()" <?= $verifiedOnly ? 'checked' : '' ?>> Verified only</label>
  <select name="sort" class="form-input" style="width:auto;margin-left:auto;">
    <option value="score" <?= $sort === 'score' ? 'selected' : '' ?>>Sort: best match</option>
    <option value="time" <?= $sort === 'time' ? 'selected' : '' ?>>Sort: soonest departure</option>
  </select>
</form>

<?php if (!$matches): ?>
  <div class="card empty-state"><i class="fa-solid fa-magnifying-glass" style="font-size:26px;color:var(--text-faint);"></i><h3>No matches found</h3><p>Try widening your filters, or check back after more students post requests.</p></div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($matches as $m): $rating = average_rating((int)$m['other_user_id']); ?>
    <div class="match-card">
      <div class="match-card__top">
        <div class="avatar"><?= e(initials($m['full_name'])) ?></div>
        <div>
          <div style="font-weight:700;font-size:14.5px;"><?= e($m['full_name']) ?></div>
          <div class="text-faint"><?= e($m['university']) ?></div>
          <div class="flex gap-sm mt-sm">
            <?php if ($m['verification_status'] === 'Verified'): ?><span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Verified</span><?php endif; ?>
            <span class="badge badge-neutral"><i class="fa-solid fa-star"></i> <?= $rating ?? 'New' ?></span>
          </div>
        </div>
        <div class="match-score"><div class="val"><?= round($m['match_score']) ?>%</div><div class="lbl">overall match</div></div>
      </div>
      <div class="divider"></div>
      <div class="route-line-mini"><span class="dot"></span><span><?= e($m['pickup_name']) ?></span><span class="line"></span><span class="dot end"></span><span><?= e($m['drop_name']) ?></span></div>
      <div class="flex gap-md text-secondary" style="font-size:12.2px;flex-wrap:wrap;">
        <span><i class="fa-solid fa-calendar"></i> <?= format_date($m['travel_date']) ?></span>
        <span><i class="fa-solid fa-clock"></i> <?= format_time($m['departure_time']) ?></span>
        <span><i class="fa-solid fa-route"></i> <?= e($m['transport_name']) ?></span>
      </div>
      <div class="flex gap-sm mt-md" style="flex-wrap:wrap;">
        <button class="btn btn-primary btn-sm" data-send-request data-match-id="<?= (int)$m['match_id'] ?>" data-receiver-id="<?= (int)$m['other_user_id'] ?>"><i class="fa-solid fa-paper-plane"></i> Send request</button>
        <a href="view-profile.php?id=<?= (int)$m['other_user_id'] ?>" class="btn btn-secondary btn-sm">View profile</a>
        <form action="actions/partner-request-action.php" method="POST" style="display:inline;">
          <?php csrf_field(); ?>
          <input type="hidden" name="op" value="dismiss"><input type="hidden" name="match_id" value="<?= (int)$m['match_id'] ?>">
          <button type="submit" class="btn btn-ghost btn-sm">Dismiss</button>
        </form>
        <form action="actions/block-user.php" method="POST" style="display:inline;">
          <?php csrf_field(); ?>
          <input type="hidden" name="blocked_id" value="<?= (int)$m['other_user_id'] ?>">
          <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--danger);" data-confirm="They won't be able to message you, send requests, or appear in your matches again." data-confirm-title="Block <?= e($m['full_name']) ?>?" data-confirm-label="Block user" data-danger="true"><i class="fa-solid fa-ban"></i> Block</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
