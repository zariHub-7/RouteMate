<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$journeyId = (int)($_GET['journey_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$pdo = get_db();

// Must be a participant of a COMPLETED journey to rate anyone from it.
$journeyStmt = $pdo->prepare(
    "SELECT j.journey_id, j.status, j.travel_date FROM Journeys j
     JOIN Journey_Participants jp ON jp.journey_id = j.journey_id AND jp.user_id = ?
     WHERE j.journey_id = ?"
);
$journeyStmt->execute([$userId, $journeyId]);
$journey = $journeyStmt->fetch();
if (!$journey || $journey['status'] !== 'Completed') {
    http_response_code(403);
    die('You can only rate partners from a journey you completed together.');
}

$partnersStmt = $pdo->prepare(
    "SELECT u.user_id, u.full_name, sv.verification_status,
            EXISTS(SELECT 1 FROM Ratings WHERE journey_id = ? AND rated_by_user_id = ? AND rated_user_id = u.user_id) AS already_rated
     FROM Journey_Participants jp
     JOIN Users u ON u.user_id = jp.user_id
     LEFT JOIN Student_Verifications sv ON sv.user_id = u.user_id
     WHERE jp.journey_id = ? AND jp.user_id != ?"
);
$partnersStmt->execute([$journeyId, $userId, $journeyId, $userId]);
$partners = $partnersStmt->fetchAll();

$pageTitle = 'Rate Your Journey';
$extraCss = ['dashboard'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="page-header"><div><span class="eyebrow">After your journey</span><h1>Rate your journey partner</h1><p>Journey #<?= $journeyId ?> · Completed <?= format_date($journey['travel_date']) ?></p></div></div>

<?php if (!$partners): ?>
  <div class="card empty-state"><h3>No partners to rate</h3><p>You were the only participant recorded on this journey.</p></div>
<?php endif; ?>

<div class="grid grid-2">
  <?php foreach ($partners as $p): ?>
  <div class="card">
    <div class="flex gap-md"><div class="avatar"><?= e(initials($p['full_name'])) ?></div><div><div style="font-weight:700;"><?= e($p['full_name']) ?></div><?php if ($p['verification_status'] === 'Verified'): ?><span class="badge badge-info"><i class="fa-solid fa-shield-halved"></i> Verified</span><?php endif; ?></div></div>
    <div class="divider"></div>
    <?php if ($p['already_rated']): ?>
      <div class="alert alert-success" style="margin:0;"><i class="fa-solid fa-circle-check"></i> You already rated <?= e($p['full_name']) ?> for this journey.</div>
    <?php else: ?>
      <form action="actions/rating-action.php" method="POST">
        <?php csrf_field(); ?>
        <input type="hidden" name="journey_id" value="<?= $journeyId ?>">
        <input type="hidden" name="rated_user_id" value="<?= (int)$p['user_id'] ?>">
        <?php foreach (['rating_score' => 'Overall rating', 'behaviour_score' => 'Behaviour', 'safety_score' => 'Safety'] as $field => $label): ?>
        <div class="field">
          <label><?= $label ?></label>
          <div class="flex gap-sm">
            <?php for ($s = 1; $s <= 5; $s++): ?>
              <label style="cursor:pointer;"><input type="radio" name="<?= $field ?>" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?> style="display:none;" onchange="this.closest('.field').querySelectorAll('i').forEach((el,i)=>el.style.color = i < <?= $s ?> ? 'var(--warning)' : 'var(--border)')"><i class="fa-solid fa-star" style="color:<?= $s <= 5 ? 'var(--warning)' : 'var(--border)' ?>;font-size:16px;" onclick="this.previousElementSibling.click()"></i></label>
            <?php endfor; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <div class="field"><label for="review_text_<?= $p['user_id'] ?>">Write a short review</label><textarea class="form-input" name="review_text" id="review_text_<?= $p['user_id'] ?>" maxlength="1000" placeholder="How was your commute with <?= e($p['full_name']) ?>?"></textarea></div>
        <button type="submit" class="btn btn-primary btn-block">Submit rating</button>
      </form>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
