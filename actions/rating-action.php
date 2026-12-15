<?php
/**
 * actions/rating-action.php
 * Enforces every rule from the brief: only participants of the SAME
 * completed journey, never rating yourself, 1-5 range (also enforced
 * by the DB CHECK constraints from migrations.sql), and only once per
 * journey/pair (also enforced by the UNIQUE constraint there).
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../journeys.php');
require_login();
require_csrf();

$userId = (int)$_SESSION['user_id'];
$journeyId = (int)($_POST['journey_id'] ?? 0);
$ratedUserId = (int)($_POST['rated_user_id'] ?? 0);
$ratingScore = (float)($_POST['rating_score'] ?? 0);
$behaviourScore = (float)($_POST['behaviour_score'] ?? 0);
$safetyScore = (float)($_POST['safety_score'] ?? 0);
$reviewText = trim($_POST['review_text'] ?? '');

if ($ratedUserId === $userId) {
    flash('error', 'You cannot rate yourself.');
    redirect('../journeys.php?tab=completed');
}
foreach ([$ratingScore, $behaviourScore, $safetyScore] as $score) {
    if ($score < 1 || $score > 5) {
        flash('error', 'Ratings must be between 1 and 5.');
        redirect('../ratings.php?journey_id=' . $journeyId);
    }
}

$pdo = get_db();

// Both users must actually be participants of this COMPLETED journey.
$check = $pdo->prepare(
    "SELECT
        (SELECT COUNT(*) FROM Journey_Participants WHERE journey_id = ? AND user_id = ?) AS me_in,
        (SELECT COUNT(*) FROM Journey_Participants WHERE journey_id = ? AND user_id = ?) AS them_in,
        (SELECT status FROM Journeys WHERE journey_id = ?) AS status"
);
$check->execute([$journeyId, $userId, $journeyId, $ratedUserId, $journeyId]);
$result = $check->fetch();

if (!$result || !$result['me_in'] || !$result['them_in'] || $result['status'] !== 'Completed') {
    flash('error', 'You can only rate a partner from a journey you both completed together.');
    redirect('../journeys.php?tab=completed');
}

try {
    $pdo->beginTransaction();

    // UNIQUE(journey_id, rated_by_user_id, rated_user_id) from migrations.sql
    // stops a duplicate rating even if this endpoint is called twice.
    $insert = $pdo->prepare(
        "INSERT INTO Ratings (journey_id, rated_by_user_id, rated_user_id, rating_score, behaviour_score, safety_score, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())"
    );
    $insert->execute([$journeyId, $userId, $ratedUserId, $ratingScore, $behaviourScore, $safetyScore]);
    $ratingId = (int)$pdo->lastInsertId();

    if ($reviewText !== '') {
        // Stored as plain text; ALWAYS escaped with htmlspecialchars() on
        // output (view-profile.php) to prevent stored XSS.
        $pdo->prepare(
            "INSERT INTO Reviews_Feedbacks (rating_id, journey_id, review_user_id, review_user_id_to, review_text, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        )->execute([$ratingId, $journeyId, $userId, $ratedUserId, $reviewText]);
    }

    notify($ratedUserId, 'Journey', 'You received a rating', current_user()['full_name'] . ' rated your last journey together.');

    $pdo->commit();
    flash('success', 'Thanks — your rating was submitted.');
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Rating failed: ' . $e->getMessage());
    flash('error', 'Could not submit your rating. You may have already rated this partner for this journey.');
}

redirect('../ratings.php?journey_id=' . $journeyId);
